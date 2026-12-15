<?php

use Database\Seeders\SightSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sights', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('type')->default('sight');           // sight | activity
            $t->foreignId('place_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::table('day_blocks', function (Blueprint $t) {
            $t->json('sight_ids')->nullable()->after('inclusions');   // auto-selected sights & activities
        });

        Schema::table('quotes', function (Blueprint $t) {
            $t->date('arrival_date')->nullable()->change();
            $t->unsignedSmallInteger('total_nights')->nullable()->after('departure_date');
        });

        // Existing quotes: total nights from the stays, meal plan on each hotel row.
        foreach (DB::table('quotes')->get(['id', 'stays', 'hotels', 'meal_plan']) as $q) {
            $hotels = json_decode($q->hotels ?? '[]', true) ?: [];
            foreach ($hotels as &$h) {
                $h['meal_plan'] ??= $q->meal_plan ?: 'cp';
            }
            DB::table('quotes')->where('id', $q->id)->update([
                'total_nights' => collect(json_decode($q->stays ?? '[]', true))->sum(fn ($s) => (int) ($s['nights'] ?? 0)),
                'hotels' => json_encode($hotels),
            ]);
        }

        // Content for the new "No meals" plan.
        if (DB::table('content_items')->exists()) {
            $now = now();
            foreach ([
                ['excluded', 'All meals (hotels are on room-only basis)', null, 20],
                ['pay_locally', 'All meals', 'Driver stops at good local restaurants', 20],
                ['faq', 'Are meals included?', 'No, the hotels are booked on room-only basis. Your driver will suggest good places to eat.', 40],
            ] as [$type, $text, $detail, $sort]) {
                DB::table('content_items')->insert(['type' => $type, 'text' => $text, 'detail' => $detail, 'condition' => 'ep',
                    'sort' => $sort, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // Sights & activities list (on a fresh install the seeder fills it after the places exist).
        if (DB::table('places')->exists()) {
            (new SightSeeder)->run();
        }
    }

    public function down(): void
    {
        Schema::table('quotes', fn (Blueprint $t) => $t->dropColumn('total_nights'));
        Schema::table('day_blocks', fn (Blueprint $t) => $t->dropColumn('sight_ids'));
        Schema::dropIfExists('sights');
        DB::table('content_items')->where('condition', 'ep')->delete();
    }
};
