<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Each itinerary chooses whether to give complimentary activities, and which ones. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $t) {
            $t->boolean('complimentary')->default(false)->after('days');
            $t->json('complimentary_ids')->nullable()->after('complimentary');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', fn (Blueprint $t) => $t->dropColumn(['complimentary', 'complimentary_ids']));
    }
};
