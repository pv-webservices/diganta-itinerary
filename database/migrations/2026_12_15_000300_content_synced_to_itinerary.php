<?php

use Database\Seeders\ContentLinksSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Content lines can depend on a sight or place in the itinerary; child charges become content too. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_items', function (Blueprint $t) {
            $t->foreignId('requires_sight_id')->nullable()->after('condition');
            $t->foreignId('requires_place_id')->nullable()->after('requires_sight_id');
        });
        if (DB::table('content_items')->exists() && DB::table('sights')->exists()) {
            (new ContentLinksSeeder)->run();
        }
    }

    public function down(): void
    {
        Schema::table('content_items', fn (Blueprint $t) => $t->dropColumn(['requires_sight_id', 'requires_place_id']));
    }
};
