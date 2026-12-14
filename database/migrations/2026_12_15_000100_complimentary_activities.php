<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Activities can be marked complimentary, with a photo and a short line, for the Complimentary activities page. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sights', function (Blueprint $t) {
            $t->boolean('is_complimentary')->default(false)->after('type');
            $t->string('photo')->nullable()->after('is_complimentary');
            $t->string('description', 160)->nullable()->after('photo');
        });
    }

    public function down(): void
    {
        Schema::table('sights', fn (Blueprint $t) => $t->dropColumn(['is_complimentary', 'photo', 'description']));
    }
};
