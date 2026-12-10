<?php

namespace App\Services;

use App\Models\ContentItem;
use App\Models\DayBlock;
use App\Models\Hotel;
use App\Models\Place;
use App\Models\Quote;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Builds the data the approved 8-page itinerary template needs (same shape as the
 * template's booking.json) from a saved quote and the content library.
 */
class BookingData
{
    public function for(Quote $q): array
    {
        $places = Place::pluck('name', 'id');
        $blocks = DayBlock::whereIn('code', collect($q->days)->pluck('code'))->get()->keyBy('code');
        $nights = $q->nights();
        $start = Carbon::parse($q->arrival_date);
        $plan = $q->meal_plan ?: 'cp';

        // Days
        $days = [];
        $ferries = [];
        $early = [];
        $extraIncluded = [];
        foreach (array_values($q->days ?? []) as $i => $row) {
            $b = $blocks[$row['code'] ?? ''] ?? null;
            if (! $b) {
                continue;
            }
            $n = count($days) + 1;
            $date = $start->copy()->addDays($n - 1);
            $timeline = $b->timeline ?? [];
            if (filled($row['note'] ?? null)) {
                $timeline[] = ['t' => 'Note', 'a' => $row['note']];
            }
            $stay = $b->stay_place_id ? ($places[$b->stay_place_id] ?? '') : '';
            $days[] = [
                'n' => $n,
                'date' => $date->format('D d M'),
                'route' => $b->route,
                'photo' => $b->photo ?: 'g1.jpg',
                'short' => $b->short,
                'start' => $b->start,
                'timeline' => $timeline,
                'tip' => $b->tip,
                'stay' => $stay,
                'meals' => $this->mealsForDay($n, $nights, $plan),
            ];
            foreach ($b->ferries ?? [] as $f) {
                $ferries[] = ['date' => $date->format('D d M'), 'from' => $f['from'], 'to' => $f['to'],
                    'operator' => 'Nautika / Green Ocean', 'time' => 'On ticket'];
            }
            if ($b->early_start) {
                $early[] = ['n' => $n, 'start' => $b->start, 'what' => $b->short];
            }
            foreach ($b->inclusions ?? [] as $line) {
                $extraIncluded[$line] = true;
            }
        }
        $dayCount = count($days);
        $end = $start->copy()->addDays(max($dayCount - 1, 0));

        // Route from the stays in the day plan
        $route = [];
        foreach ($days as $d) {
            if ($d['stay'] === '') {
                continue;
            }
            $last = array_key_last($route);
            if ($last !== null && $route[$last]['place'] === $d['stay']) {
                $route[$last]['nights']++;
            } else {
                $route[] = ['place' => $d['stay'], 'nights' => 1];
            }
        }
        $perPlace = [];
        foreach ($route as $r) {
            $perPlace[$r['place']] = ($perPlace[$r['place']] ?? 0) + $r['nights'];
        }

        // Hotels, one row per place
        $hotelNames = Hotel::pluck('name', 'id');
        $hotels = [];
        foreach ($q->hotels ?? [] as $h) {
            $place = $places[$h['place_id'] ?? 0] ?? null;
            if (! $place) {
                continue;
            }
            $nightNos = collect($days)->filter(fn ($d) => $d['stay'] === $place)->pluck('n')->all();
            $names = collect($h['hotel_ids'] ?? [])->map(fn ($id) => $hotelNames[$id] ?? null)->filter()->implode(' / ');
            $hotels[] = [
                'place' => $place,
                'hotel' => $names ?: 'To be confirmed',
                'room' => $h['room'] ?: 'AC Room',
                'meal' => ['cp' => 'Breakfast', 'map' => 'Breakfast & Dinner', 'ap' => 'All meals'][$plan],
                'nights' => $this->nightLabel($nightNos),
                'count' => count($nightNos),
            ];
        }

        // Guests & price
        $guestsLabel = $q->adults.' Adult'.($q->adults == 1 ? '' : 's')
            .($q->children ? ' + '.$q->children.' Child'.($q->children == 1 ? '' : 'ren') : '')
            .($q->infants ? ' + '.$q->infants.' Infant'.($q->infants == 1 ? '' : 's') : '');
        $arr = $q->toArray();
        $base = Quote::baseFor($arr);
        $gst = (int) round($base * $q->gst_pct / 100);
        $total = $base + $gst;
        $first = (int) round($total * .25);
        $optionB = null;
        if ($q->option_b_amount) {
            $optionB = [
                'label' => 'With '.strtolower(Quote::MEAL_PLANS[$q->option_b_meal_plan ?? 'map'] ?? 'other meal plan'),
                'total' => Quote::totalFor(array_merge($arr, ['amount' => $q->option_b_amount])),
            ];
        }

        // Inclusions
        $packed = collect($early)->filter(fn ($e) => str_contains(strtolower((string) $e['start']), 'am'))->pluck('n');
        $mealLine = $this->mealLine($nights, $plan).' (hotel\'s fixed menu'
            .($packed->isNotEmpty() ? '; packed on Day '.$packed->implode(' & ') : '').')';
        $fixed = ContentItem::listFor('included', $plan);
        $included = [];
        foreach ($fixed->where('sort', '<', 100) as $i) {
            $included[] = str_replace('{meals}', $mealLine, $i->text);
        }
        foreach (array_keys($extraIncluded) as $line) {
            $included[] = $line;
        }
        foreach ($fixed->where('sort', '>=', 100) as $i) {
            $included[] = $i->text;
        }
        if (! $ferries) {
            $included = array_values(array_filter($included, fn ($l) => ! str_contains($l, 'ferries')));
        }

        $company = Setting::get('company', []);
        $brand = Setting::get('branding', []);
        // The staff member who made the itinerary is the bookings & payments contact.
        if ($q->user && filled($q->user->phone)) {
            $company['team'] ??= [];
            $company['team'][1] = [
                'name' => $q->user->name,
                'role' => 'Your travel expert · bookings & payments',
                'phone' => $q->user->phone,
            ];
            ksort($company['team']);
            $company['team'] = array_values($company['team']);
        }
        $peak = $this->isPeak($start, $end);

        return [
            'company' => $company,
            'quote' => [
                'no' => $q->quote_no,
                'date' => ($q->created_at ?? now())->format('d M Y'),
                'status' => $q->status === 'confirmed' ? 'Confirmed booking' : 'Quotation',
                'valid_till' => ($q->created_at ?? now())->copy()->addDays($q->valid_days ?: 7)->format('d M Y'),
            ],
            'guest' => [
                'name' => $q->client_name,
                'adults' => (int) $q->adults,
                'children' => (int) $q->children,
                'infants' => (int) $q->infants,
                'children_ages' => $q->children_ages,
                'label' => $guestsLabel,
                'count' => (int) $q->adults + (int) $q->children + (int) $q->infants,
            ],
            'trip' => [
                'title' => $q->title ?: ($q->routePreset?->title ?: 'Heritage, Islands & Hidden Wonders'),
                'package_type' => $q->package_type ?: ($q->children || $q->infants ? 'Family Package' : ($q->adults == 2 ? 'Couple Package' : 'Group Package')),
                'nights' => max($dayCount - 1, 0),
                'days' => $dayCount,
                'start' => $start->format('D d M Y'),
                'end' => $end->format('D d M Y'),
                'range' => $this->range($start, $end),
                'route' => $route,
                'route_summary' => collect($perPlace)->map(fn ($n, $p) => "$p {$n}N")->implode(' · '),
                'peak_season' => $peak,
                'vehicle' => $q->vehicle ?: 'Private AC car (sedan/SUV as per group size), point-to-point as per itinerary',
                'early' => $early,
                'notes' => $q->notes,
            ],
            'badges' => array_values(array_filter([
                ['icon' => 'hotel', 'label' => "AC rooms, {$nights} nights"],
                ['icon' => 'coffee', 'label' => $this->mealBadge($nights, $plan)],
                ['icon' => 'car', 'label' => 'Private AC car'],
                $ferries ? ['icon' => 'ship', 'label' => 'Ferry tickets included'] : null,
                ['icon' => 'ticket', 'label' => 'Entry & boat tickets'],
            ])),
            'days' => $days,
            'hotels' => $hotels,
            'ferries' => $ferries,
            'price' => [
                'base_label' => "Package cost ({$guestsLabel})",
                'base' => $base,
                'gst_pct' => rtrim(rtrim(number_format($q->gst_pct, 2), '0'), '.'),
                'gst' => $gst,
                'total' => $total,
                'paid' => (int) $q->paid,
                'balance' => $total - (int) $q->paid,
                'schedule' => [
                    ['when' => 'At booking', 'pct' => 25, 'amt' => $first],
                    ['when' => 'When hotel & ferry vouchers are issued', 'pct' => 25, 'amt' => $first],
                    ['when' => 'Before arrival in Andaman', 'pct' => 50, 'amt' => $total - 2 * $first],
                ],
                'basis_note' => $this->basisNote($q),
                'option_b' => $optionB,
            ],
            'included' => $included,
            'excluded' => ContentItem::listFor('excluded', $plan)->pluck('text')->all(),
            'pay_locally' => ContentItem::listFor('pay_locally', $plan)->map(fn ($i) => ['item' => $i->text, 'note' => $i->detail])->all(),
            'faqs' => ContentItem::listFor('faq', $plan)->map(fn ($i) => ['q' => $i->text, 'a' => $i->detail])->all(),
            'partners' => $brand['partners'] ?? [],
            'reviews' => $brand['reviews'] ?? [],
            'certifications' => $brand['certifications'] ?? [],
            'ferry_partners' => $brand['ferry_partners'] ?? [],
            'collage' => $brand['collage'] ?? [],
            'logo' => $brand['logo'] ?? 'logo.png',
            'logo_white' => $brand['logo_white'] ?? 'logo_white.png',
        ];
    }

    public function mealsForDay(int $n, int $nights, string $plan): string
    {
        $m = '';
        if ($n >= 2) {
            $m .= 'B';
        }
        if ($plan === 'ap' && $n <= $nights) {
            $m .= 'L';
        }
        if (in_array($plan, ['map', 'ap'], true) && $n <= $nights) {
            $m .= 'D';
        }

        return $m;
    }

    private function mealLine(int $n, string $plan): string
    {
        $b = "$n breakfast".($n == 1 ? '' : 's');

        return match ($plan) {
            'map' => "$b and $n dinner".($n == 1 ? '' : 's'),
            'ap' => "$b, $n lunch".($n == 1 ? '' : 'es')." and $n dinner".($n == 1 ? '' : 's'),
            default => $b,
        };
    }

    private function mealBadge(int $n, string $plan): string
    {
        return match ($plan) {
            'map' => "$n breakfasts & dinners",
            'ap' => 'All meals included',
            default => "$n breakfast".($n == 1 ? '' : 's'),
        };
    }

    private function nightLabel(array $nos): string
    {
        if (! $nos) {
            return '';
        }
        $last = array_pop($nos);

        return (count($nos) ? 'Nights '.implode(', ', $nos).' & ' : 'Night ').$last;
    }

    private function range(Carbon $a, Carbon $b): string
    {
        if ($a->format('Y-m') === $b->format('Y-m')) {
            return $a->format('d').' – '.$b->format('d M Y');
        }
        if ($a->year === $b->year) {
            return $a->format('d M').' – '.$b->format('d M Y');
        }

        return $a->format('d M Y').' – '.$b->format('d M Y');
    }

    /** Peak season: any night between 15 Dec and 15 Jan. */
    private function isPeak(Carbon $a, Carbon $b): bool
    {
        for ($d = $a->copy(); $d->lte($b); $d->addDay()) {
            $md = (int) $d->format('md');
            if ($md >= 1215 || $md <= 115) {
                return true;
            }
        }

        return false;
    }

    private function basisNote(Quote $q): ?string
    {
        $inr = fn ($n) => \App\Support\Money::inr($n);
        $note = match ($q->price_basis) {
            'per_person' => $inr($q->amount).' per adult',
            'per_couple' => $inr($q->amount).' per couple',
            default => null,
        };
        if ($note && $q->children && $q->child_amount) {
            $note .= ' · '.$inr($q->child_amount).' per child';
        }
        if ($q->min_pax) {
            $note = trim(($note ? $note.' · ' : '').'minimum '.$q->min_pax.' guests');
        }
        if ($q->gst_mode === 'included') {
            $note = trim(($note ? $note.' · ' : '').'quoted price includes GST');
        }

        return $note;
    }
}
