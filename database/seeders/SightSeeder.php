<?php

namespace Database\Seeders;

use App\Models\DayBlock;
use App\Models\Place;
use App\Models\Sight;
use Illuminate\Database\Seeder;

/** Main sights & activities, and which of them each day plan selects automatically. Safe to run again. */
class SightSeeder extends Seeder
{
    public function run(): void
    {
        $list = [
            'Port Blair' => ['Cellular Jail', "Corbyn's Cove Beach", 'Chidiya Tapu', 'Jolly Buoy Island', 'Wandoor Beach',
                'Mount Manipur National Park (formerly Mount Harriet National Park)', 'Ross Island', 'North Bay Island',
                'Baratang Island (Jarawa Tribal Reserve en route and Limestone Caves)'],
            'Havelock' => ['Radhanagar Beach', 'Kalapathar Beach', 'Elephant Beach'],
            'Neil' => ['Bharatpur Beach', 'Laxmanpur Beach', 'Natural Bridge'],
        ];
        $activities = ['Jet Skiing', 'Scuba Diving (Shore Dive / Boat Dive)', 'Kayaking', 'Glass-Bottom Boat Ride', 'Sea Walk',
            'Semi-Submarine Ride', 'Parasailing', 'Stargazing', 'High Tea & Snacks at Sunset Point', 'Snorkeling'];

        $ids = [];
        foreach ($list as $place => $names) {
            foreach ($names as $i => $name) {
                $ids[$name] = Sight::firstOrCreate(['name' => $name],
                    ['type' => 'sight', 'place_id' => Place::idFor($place), 'sort' => $i + 1])->id;
            }
        }
        foreach ($activities as $i => $name) {
            Sight::firstOrCreate(['name' => $name], ['type' => 'activity', 'sort' => $i + 1]);
        }

        // Auto-selected on each day plan (only where the admin has not chosen yet).
        $auto = [
            'arrival_pb' => ['Cellular Jail', "Corbyn's Cove Beach"],
            'pb_ross_northbay' => ['Ross Island', 'North Bay Island'],
            'pb_baratang' => ['Baratang Island (Jarawa Tribal Reserve en route and Limestone Caves)'],
            'pb_hl_radhanagar' => ['Radhanagar Beach'],
            'pb_hl_radhanagar_kalapathar' => ['Kalapathar Beach', 'Radhanagar Beach'],
            'hl_elephant_kalapathar' => ['Elephant Beach', 'Kalapathar Beach'],
            'hl_elephant' => ['Elephant Beach'],
            'hl_kalapathar' => ['Kalapathar Beach'],
            'hl_neil' => ['Bharatpur Beach', 'Laxmanpur Beach'],
            'neil_naturalbridge' => ['Natural Bridge'],
            'neil_pb_naturalbridge' => ['Natural Bridge'],
            'hl_neil_daytrip_pb' => ['Bharatpur Beach', 'Laxmanpur Beach', 'Natural Bridge'],
        ];
        foreach ($auto as $code => $names) {
            $block = DayBlock::where('code', $code)->first();
            if ($block && $block->sight_ids === null) {
                $block->update(['sight_ids' => array_map(fn ($n) => (string) $ids[$n], $names)]);
            }
        }
    }
}
