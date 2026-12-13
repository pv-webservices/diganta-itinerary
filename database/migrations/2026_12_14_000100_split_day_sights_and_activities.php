<?php

use App\Models\Sight;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Each day of a saved quote gets separate main sights, activities and a note. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('quotes')->select('id', 'days')->get() as $q) {
            $days = json_decode((string) $q->days, true);
            if (! is_array($days)) {
                continue;
            }
            foreach ($days as $k => $row) {
                if (! is_array($row) || array_key_exists('activities', $row)) {
                    continue;
                }
                $days[$k] = [...$row, ...Sight::split((array) ($row['sights'] ?? [])), 'note' => $row['note'] ?? ''];
            }
            DB::table('quotes')->where('id', $q->id)->update(['days' => json_encode($days)]);
        }
    }

    public function down(): void {}
};
