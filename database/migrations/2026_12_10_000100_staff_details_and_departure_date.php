<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone')->nullable()->after('email');
            $t->string('code', 4)->nullable()->after('phone');
        });

        Schema::table('quotes', function (Blueprint $t) {
            $t->date('departure_date')->nullable()->after('arrival_date');
        });

        foreach (DB::table('quotes')->whereNotNull('arrival_date')->get(['id', 'arrival_date', 'stays']) as $q) {
            $nights = collect(json_decode($q->stays ?? '[]', true))->sum(fn ($s) => (int) ($s['nights'] ?? 0));
            DB::table('quotes')->where('id', $q->id)
                ->update(['departure_date' => Carbon::parse($q->arrival_date)->addDays($nights)->toDateString()]);
        }
    }

    public function down(): void
    {
        Schema::table('quotes', fn (Blueprint $t) => $t->dropColumn('departure_date'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['phone', 'code']));
    }
};
