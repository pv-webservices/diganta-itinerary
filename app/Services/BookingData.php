<?php

namespace App\Services;

use App\Models\ContentItem;
use App\Models\DayBlock;
use App\Models\Hotel;
use App\Models\Place;
use App\Models\Quote;
use App\Models\Setting;
use App\Models\Sight;
use Illuminate\Support\Carbon;

/**
 * Builds the data the approved 8-page itinerary template needs (same shape as the
 * template's booking.json) from a saved quote and the content library.
 */
class BookingData
{
    public const MEAL_LABELS = ['ep' => 'No meals (room only)', 'cp' => 'Breakfast', 'bl' => 'Breakfast & Lunch', 'map' => 'Breakfast & Dinner', 'ap' => 'All meals'];

    private const PLAN_RANK = ['ep' => 0, 'cp' => 1, 'bl' => 2, 'map' => 2, 'ap' => 3];

    public function for(Quote $q): array
    {
        $places = Place::pluck('name', 'id');
        $blocks = DayBlock::whereIn('code', collect($q->days)->pluck('code'))->get()->keyBy('code');
        $sightNames = Sight::pluck('name', 'id');
        $nights = $q->nights();
        $dated = $q->arrival_date !== null;
        $start = $dated ? Carbon::parse($q->arrival_date) : null;
        $fmt = fn (int $n) => $dated ? $start->copy()->addDays($n - 1)->format('D d M') : '';

        // Meal plan per place (from the hotel rows), and the plainest plan for the fixed texts.
        $planByPlace = [];
        foreach ($q->hotels ?? [] as $h) {
            if ($name = $places[$h['place_id'] ?? 0] ?? null) {
                $planByPlace[$name] = $h['meal_plan'] ?? ($q->meal_plan ?: 'cp');
            }
        }
        $plans = array_values(array_unique($planByPlace)) ?: [$q->meal_plan ?: 'cp'];
        usort($plans, fn ($a, $b) => (self::PLAN_RANK[$a] ?? 1) <=> (self::PLAN_RANK[$b] ?? 1));
        $plan = $plans[0];
        $mixed = count($plans) > 1;

        // Days
        $days = [];
        $ferries = [];
        $extraIncluded = [];
        $pickedIds = [];
        foreach (array_values($q->days ?? []) as $row) {
            $b = $blocks[$row['code'] ?? ''] ?? null;
            if (! $b) {
                continue;
            }
            $n = count($days) + 1;
            $picked = match (true) {
                array_key_exists('activities', $row) => ['sights' => (array) ($row['sights'] ?? []), 'activities' => (array) $row['activities']],
                array_key_exists('sights', $row) => Sight::split((array) $row['sights']),   // saved before the split
                default => Sight::split($b->sight_ids ?? []),
            };
            $names = fn (array $ids) => collect($ids)->map(fn ($id) => $sightNames[$id] ?? null)->filter()->values()->all();
            array_push($pickedIds, ...array_map('intval', [...$picked['sights'], ...$picked['activities']]));
            $sights = $names($picked['sights']);
            $activities = $names($picked['activities']);
            $stay = $b->stay_place_id ? ($places[$b->stay_place_id] ?? '') : '';
            $days[] = [
                'n' => $n,
                'date' => $fmt($n),
                'route' => $b->route,
                'photo' => $b->photo ?: 'g1.jpg',
                'timeline' => $this->timeline($b->timeline ?? [], $sights, $activities, $row['note'] ?? null),
                'sights' => $sights,
                'activities' => $activities,
                'tip' => $b->tip,
                'stay' => $stay,
                'meals' => '',
            ];
            foreach ($b->ferries ?? [] as $f) {
                $ferries[] = ['date' => $dated ? $fmt($n) : 'Day '.$n, 'from' => $f['from'], 'to' => $f['to'],
                    'operator' => 'Nautika / Green Ocean', 'time' => 'On ticket'];
            }
            foreach ($b->inclusions ?? [] as $line) {
                $extraIncluded[$line] = true;
            }
        }
        // Meals: breakfast comes from last night's hotel, lunch and dinner from tonight's.
        $counts = ['B' => 0, 'L' => 0, 'D' => 0];
        foreach ($days as $i => $d) {
            $last = $i > 0 ? ($planByPlace[$days[$i - 1]['stay']] ?? $plan) : null;
            $tonight = $d['stay'] !== '' ? ($planByPlace[$d['stay']] ?? $plan) : null;
            $m = ($last && $last !== 'ep' ? 'B' : '').(in_array($tonight, ['bl', 'ap'], true) ? 'L' : '').(in_array($tonight, ['map', 'ap'], true) ? 'D' : '');
            $days[$i]['meals'] = $m;
            foreach (str_split($m) as $k) {
                $counts[$k]++;
            }
        }
        $dayCount = count($days);
        $end = $dated ? $start->copy()->addDays(max($dayCount - 1, 0)) : null;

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
                'room' => ($h['room'] ?? null) ?: 'AC Room',
                'meal' => self::MEAL_LABELS[$planByPlace[$place] ?? $plan] ?? 'Breakfast',
                'nights' => $this->nightLabel($nightNos),
                'count' => count($nightNos),
            ];
        }
        $hotelByPlace = collect($hotels)->pluck('hotel', 'place');
        foreach ($days as $i => $d) {
            $days[$i]['hotel'] = $d['stay'] !== '' ? ($hotelByPlace[$d['stay']] ?? 'To be confirmed') : '';
        }

        // Guests & price
        $guestsLabel = $q->adults.' Adult'.($q->adults == 1 ? '' : 's')
            .($q->children ? ' + '.$q->children.' Child'.($q->children == 1 ? '' : 'ren') : '')
            .($q->infants ? ' + '.$q->infants.' Infant'.($q->infants == 1 ? '' : 's') : '');
        $base = Quote::baseFor($q->toArray());
        $gst = (int) round($base * $q->gst_pct / 100);
        $total = $base + $gst;
        $first = (int) round($total * .25);

        // Inclusions, kept in step with this itinerary: a line tied to a sight or place prints only when the trip has it,
        // and a line whose placeholder ({meals}, {ferries}, {complimentary}) is empty is left out.
        $placeIds = collect($q->stays ?? [])->pluck('place_id')->filter()->map(fn ($id) => (int) $id)
            ->merge($blocks->pluck('stay_place_id')->filter()->map(fn ($id) => (int) $id))->unique()->values()->all();
        $fits = fn (ContentItem $i) => $i->fits(array_values(array_unique($pickedIds)), $placeIds);
        $ferryRoute = $ferries ? implode(' – ', [$ferries[0]['from'], ...array_column($ferries, 'to')]) : '';
        $complimentary = ($q->complimentary ? Sight::complimentary()->whereIn('id', array_map('intval', (array) $q->complimentary_ids)) : collect())->values();
        $fill = [
            '{meals}' => (string) $this->mealLine($counts),
            '{ferries}' => $ferryRoute,
            '{complimentary}' => $complimentary->pluck('name')->implode(', '),
        ];
        $line = function (ContentItem $i) use ($fill): ?string {
            foreach ($fill as $key => $value) {
                if (str_contains($i->text, $key) && $value === '') {
                    return null;
                }
            }

            return strtr($i->text, $fill);
        };
        $fixed = ContentItem::listFor('included', $plan)->filter($fits);
        $included = [
            ...$fixed->where('sort', '<', 100)->map($line)->filter()->values()->all(),
            ...array_keys($extraIncluded),
            ...$fixed->where('sort', '>=', 100)->map($line)->filter()->values()->all(),
        ];

        $company = Setting::get('company', []);
        $brand = Setting::get('branding', []);
        // The staff member who made the itinerary is the guest's contact everywhere in it.
        // Never another team member: without a mobile on the maker's profile, the office number is shown with their name.
        $contact = [
            'name' => $q->user?->name ?: ($company['name'] ?? 'Diganta Travels'),
            'phone' => filled($q->user?->phone) ? $q->user->phone : ($company['phone'] ?? ''),
            'role' => 'Your travel expert · bookings, payments and help on the trip',
        ];
        $contact['tel'] = preg_replace('/[^0-9+]/', '', (string) $contact['phone']);
        if ($q->user && filled($q->user->phone)) {
            $company['phone'] = $contact['phone'];
            $company['phone_tel'] = $contact['tel'];
            $digits = preg_replace('/\D/', '', $contact['phone']);
            $company['whatsapp_url'] = 'https://wa.me/'.(strlen($digits) === 10 ? '91'.$digits : $digits);
        }
        $peak = $dated && $this->isPeak($start, $end);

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
            'contact' => $contact,
            'trip' => [
                'title' => $q->title ?: ($q->routePreset?->title ?: 'Heritage, Islands & Hidden Wonders'),
                'package_type' => $q->package_type ?: ($q->children || $q->infants ? 'Family Package' : ($q->adults == 2 ? 'Couple Package' : 'Group Package')),
                'nights' => max($dayCount - 1, 0),
                'days' => $dayCount,
                'dated' => $dated,
                'start' => $dated ? $start->format('D d M Y') : '',
                'end' => $dated ? $end->format('D d M Y') : '',
                'range' => $dated ? $this->range($start, $end) : '',
                'length' => max($dayCount - 1, 0).' Nights / '.$dayCount.' Days',
                'route' => $route,
                'route_summary' => collect($perPlace)->map(fn ($n, $p) => "$p {$n}N")->implode(' · '),
                'peak_season' => $peak,
                'vehicle' => $q->vehicle ?: 'Private AC car (sedan/SUV as per group size), point-to-point as per itinerary',
                'notes' => trim((string) $q->notes),
            ],
            'badges' => array_values(array_filter([
                ['icon' => 'hotel', 'label' => 'AC rooms, '.max($dayCount - 1, 0).' nights'],
                $this->mealBadge($counts) ? ['icon' => 'coffee', 'label' => $this->mealBadge($counts)] : null,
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
            ],
            'included' => $included,
            'excluded' => ContentItem::listFor('excluded', $plan)->filter($fits)
                ->map(fn ($i) => $mixed && $i->condition !== 'always' ? $i->text.' (except those listed as included)' : $i->text)->values()->all(),
            'pay_locally' => ContentItem::listFor('pay_locally', $plan)->filter($fits)
                ->map(fn ($i) => ['item' => $mixed && $i->condition !== 'always' ? $i->text.' not included at your hotel' : $i->text, 'note' => $i->detail])->values()->all(),
            'faqs' => ContentItem::listFor('faq', $plan)->filter($fits)->map(fn ($i) => $mixed && $i->condition !== 'always'
                ? ['q' => 'Which meals are included?', 'a' => collect($planByPlace)->map(fn ($p, $place) => $place.': '.strtolower(self::MEAL_LABELS[$p] ?? $p))->implode('; ').'.']
                : ['q' => $i->text, 'a' => $i->detail])->values()->all(),
            'child_charges' => $q->children ? ContentItem::listFor('child', $plan)->filter($fits)->pluck('text')->values()->all() : [],
            'complimentary' => $complimentary
                ->map(fn (Sight $s) => ['name' => $s->name, 'photo' => $s->photo, 'text' => (string) $s->description])->values()->all(),
            'partners' => $brand['partners'] ?? [],
            'reviews' => $brand['reviews'] ?? [],
            'certifications' => $brand['certifications'] ?? [],
            'ferry_partners' => $brand['ferry_partners'] ?? [],
            'collage' => $brand['collage'] ?? [],
            'logo' => $brand['logo'] ?? 'logo.png',
            'logo_white' => $brand['logo_white'] ?? 'logo_white.png',
        ];
    }

    /** The day's timeline with Afternoon / Evening lines replaced by the chosen main sights and activities, then the day's note. */
    private function timeline(array $rows, array $sights, array $activities, ?string $note): array
    {
        $picked = array_values(array_filter([
            $sights ? ['t' => 'Main sights', 'a' => implode(', ', $sights)] : null,
            $activities ? ['t' => 'Activities', 'a' => implode(', ', $activities)] : null,
        ]));
        $out = [];
        $placed = false;
        foreach ($rows as $r) {
            if (preg_match('/afternoon|evening/i', (string) ($r['t'] ?? ''))) {
                if (! $placed) {
                    array_push($out, ...$picked);
                }
                $placed = true;

                continue;
            }
            $out[] = $r;
        }
        if (! $placed) {
            array_push($out, ...$picked);
        }
        if (filled($note)) {
            $out[] = ['t' => 'Note', 'a' => trim($note)];
        }

        return $out;
    }

    private function mealLine(array $c): ?string
    {
        $parts = [];
        foreach (['B' => ['breakfast', 'breakfasts'], 'L' => ['lunch', 'lunches'], 'D' => ['dinner', 'dinners']] as $k => [$one, $many]) {
            if ($c[$k] > 0) {
                $parts[] = $c[$k].' '.($c[$k] == 1 ? $one : $many);
            }
        }
        if (! $parts) {
            return null;
        }
        $last = array_pop($parts);

        return ucfirst(($parts ? implode(', ', $parts).' and ' : '').$last)." (hotel's fixed menu)";
    }

    private function mealBadge(array $c): ?string
    {
        if (! array_sum($c)) {
            return null;
        }
        if ($c['L'] > 0 && $c['D'] > 0) {
            return 'Meals included';
        }
        $parts = [];
        foreach (['B' => 'breakfast', 'L' => 'lunch', 'D' => 'dinner'] as $k => $word) {
            if ($c[$k] > 0) {
                $parts[] = $c[$k].' '.$word.($c[$k] == 1 ? '' : ($k === 'L' ? 'es' : 's'));
            }
        }

        return implode(' & ', $parts);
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
        if ($q->gst_mode === 'included') {
            $note = trim(($note ? $note.' · ' : '').'quoted price includes GST');
        }

        return $note;
    }
}
