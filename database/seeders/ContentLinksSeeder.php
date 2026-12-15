<?php

namespace Database\Seeders;

use App\Models\ContentItem;
use App\Models\Sight;
use Illuminate\Database\Seeder;

/**
 * Ties the standard Included lines to the itinerary (ferry route, Cellular Jail, complimentary activities)
 * and adds the child charges. Safe to run again: it only fills what is missing.
 */
class ContentLinksSeeder extends Seeder
{
    public function run(): void
    {
        ContentItem::where('type', 'included')->where('text', 'like', 'Private ferries Port Blair – Havelock – Neil – Port Blair%')
            ->update(['text' => 'Private ferries {ferries} (Nautika / Green Ocean, subject to seats)']);

        if ($jail = Sight::where('name', 'Cellular Jail')->value('id')) {
            ContentItem::where('type', 'included')->where('text', 'like', 'Cellular Jail entry%')->whereNull('requires_sight_id')
                ->update(['requires_sight_id' => $jail]);
        }

        ContentItem::firstOrCreate(['type' => 'included', 'text' => 'Complimentary: {complimentary}'],
            ['condition' => 'always', 'sort' => 60, 'is_active' => true]);

        foreach ([
            ['Below 2 years: no charges for ferry, hotel or car.', 10],
            ['2 to 5 years: ferry tickets are charged. No hotel or car charges.', 20],
            ['Above 5 years: all charges apply.', 30],
        ] as [$text, $sort]) {
            ContentItem::firstOrCreate(['type' => 'child', 'text' => $text], ['condition' => 'always', 'sort' => $sort, 'is_active' => true]);
        }
    }
}
