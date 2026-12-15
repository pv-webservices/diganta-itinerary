<?php

namespace App\Services;

use App\Models\DayBlock;
use App\Models\Sight;
use App\Models\Hotel;
use App\Models\Place;

/**
 * Turns a few staff choices (nights per island) into a full day plan with its
 * auto-selected sights, and default hotel suggestions, following Diganta's usual order.
 */
class ItineraryBuilder
{
    public const PB = 'Port Blair';
    public const HL = 'Havelock';
    public const NEIL = 'Neil';

    /**
     * @param  array  $stays  [{place_id, nights}] nights per place (Neil with 0 nights = day visit)
     * @param  array  $addons  ['ross_northbay', 'baratang', 'elephant']
     * @return array{days: array<int, array{code: string, sights: string[]}>, warnings: string[]}
     */
    public function days(array $stays, array $addons = []): array
    {
        $names = Place::pluck('name', 'id');
        $n = [self::PB => null, self::HL => null, self::NEIL => null];
        $warnings = [];

        foreach ($stays as $s) {
            $name = $names[$s['place_id'] ?? 0] ?? null;
            if ($name === null) {
                continue;
            }
            if (! array_key_exists($name, $n)) {
                $warnings[] = "Day plans for {$name} are not automatic yet. Add its days by hand below.";

                continue;
            }
            $n[$name] = ($n[$name] ?? 0) + (int) ($s['nights'] ?? 0);
        }

        $P = (int) ($n[self::PB] ?? 0);
        $H = $n[self::HL];
        $N = $n[self::NEIL];
        $ross = in_array('ross_northbay', $addons, true);
        $baratang = in_array('baratang', $addons, true);
        $elephant = in_array('elephant', $addons, true);

        $codes = ['arrival_pb'];
        $islands = ($H ?? 0) > 0 || $N !== null;

        if (! $islands) {
            $extras = max($P - 1, 0);
            foreach ([$ross ? 'pb_ross_northbay' : null, $baratang ? 'pb_baratang' : null] as $c) {
                if ($c && $extras > 0) {
                    $codes[] = $c;
                    $extras--;
                }
            }
            $codes = array_merge($codes, array_fill(0, $extras, 'pb_leisure'));
            $codes[] = 'departure';

            return ['days' => $this->wrap($codes), 'warnings' => $warnings];
        }

        // Port Blair: night 1 on arrival, one night on return from the islands, extras around them.
        $extras = max($P - 2, 0);
        if ($P < 2) {
            $warnings[] = 'Port Blair needs at least 2 nights (arrival and return from the islands).';
        }
        $before = [];
        $after = [];
        if ($ross) {
            if ($extras > 0) {
                $before[] = 'pb_ross_northbay';
                $extras--;
            } else {
                $warnings[] = 'No free Port Blair day for Ross & North Bay. Add a Port Blair night.';
            }
        }
        if ($baratang) {
            if ($extras > 0) {
                $after[] = 'pb_baratang';
                $extras--;
            } else {
                $warnings[] = 'No free Port Blair day for Baratang. Add a Port Blair night.';
            }
        }
        $after = array_merge($after, array_fill(0, $extras, 'pb_leisure'));
        $codes = array_merge($codes, $before);

        // Havelock
        $H = (int) ($H ?? 0);
        if ($H > 0) {
            $hlExtras = $H - 1;
            $hl = [];
            if ($elephant && $hlExtras >= 2) {
                $hl = ['hl_elephant', 'hl_kalapathar'];
            } elseif ($elephant && $hlExtras === 1) {
                $hl = ['hl_elephant_kalapathar'];
            } elseif ($hlExtras >= 1) {
                $hl = ['hl_kalapathar'];
            }
            if ($elephant && $hlExtras === 0) {
                $warnings[] = 'No free Havelock day for Elephant Beach. Add a Havelock night.';
            }
            $hl = array_slice(array_merge($hl, array_fill(0, max($hlExtras - count($hl), 0), 'hl_leisure')), 0, $hlExtras);
            $codes[] = $hlExtras === 0 ? 'pb_hl_radhanagar_kalapathar' : 'pb_hl_radhanagar';
            $codes = array_merge($codes, $hl);
        }

        // Neil, then back to Port Blair
        if ($N === null) {
            $codes[] = 'hl_pb';
        } elseif ($N === 0) {
            $codes[] = 'hl_neil_daytrip_pb';
        } else {
            $codes[] = 'hl_neil';
            $neilExtras = $N - 1;
            if ($neilExtras > 0) {
                $codes[] = 'neil_naturalbridge';
                $codes = array_merge($codes, array_fill(0, $neilExtras - 1, 'neil_leisure'));
                $codes[] = 'neil_pb';
            } else {
                $codes[] = 'neil_pb_naturalbridge';
            }
        }

        $codes = array_merge($codes, $after);
        $codes[] = 'departure';

        return ['days' => $this->wrap($codes), 'warnings' => $warnings];
    }

    /**
     * One row per place in the order guests reach it, with up to 3 hotels of the chosen category.
     * $mealPlans keeps the meal plan already chosen per place (place_id => plan).
     */
    public function hotels(array $stays, string $category, array $mealPlans = []): array
    {
        $rows = [];
        foreach ($stays as $s) {
            $pid = (int) ($s['place_id'] ?? 0);
            if (! $pid || (int) ($s['nights'] ?? 0) < 1 || isset($rows[$pid])) {
                continue;
            }
            $ids = Hotel::where('place_id', $pid)->where('is_active', true)
                ->where('category', $category)->orderBy('sort')->limit(3)->pluck('id')->all();
            $rows[$pid] = ['place_id' => $pid, 'hotel_ids' => array_map('strval', $ids), 'room' => 'AC Room',
                'meal_plan' => $mealPlans[$pid] ?? 'cp'];
        }

        return array_values($rows);
    }

    /** Fixed day list from a preset, if it has one. */
    public function presetDays(array $codes): array
    {
        $known = DayBlock::whereIn('code', $codes)->pluck('code')->all();

        return $this->wrap(array_values(array_filter($codes, fn ($c) => in_array($c, $known, true))));
    }

    /**
     * The main sights and activities a day plan selects automatically (ids as strings, as the form uses them).
     *
     * @return array{sights: string[], activities: string[]}
     */
    public function sightsFor(?string $code): array
    {
        $ids = $code ? (DayBlock::where('code', $code)->first()?->sight_ids ?? []) : [];

        return Sight::split($ids);
    }

    private function wrap(array $codes): array
    {
        $auto = DayBlock::whereIn('code', $codes)->get(['code', 'sight_ids'])
            ->mapWithKeys(fn (DayBlock $b) => [$b->code => Sight::split($b->sight_ids ?? [])]);

        return array_map(fn ($c) => ['code' => $c, ...($auto[$c] ?? ['sights' => [], 'activities' => []]), 'note' => ''], $codes);
    }
}
