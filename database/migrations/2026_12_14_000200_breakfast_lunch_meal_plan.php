<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Texts for the new "Breakfast + Lunch" meal plan. */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('content_items')->exists() || DB::table('content_items')->where('condition', 'bl')->exists()) {
            return;
        }
        $now = now();
        foreach ([
            ['excluded', 'Dinners', null],
            ['pay_locally', 'Dinners', 'Driver suggests good local restaurants'],
            ['faq', 'Is dinner included?', "Breakfast and lunch are included on the hotel's fixed menu. Your driver will suggest good places for dinner."],
        ] as [$type, $text, $detail]) {
            DB::table('content_items')->insert(['type' => $type, 'text' => $text, 'detail' => $detail, 'condition' => 'bl',
                'sort' => $type === 'faq' ? 40 : 20, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        DB::table('content_items')->where('condition', 'bl')->delete();
    }
};
