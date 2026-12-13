<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A main sight or an activity that staff can add to a day of the itinerary. */
class Sight extends Model
{
    public const TYPES = ['sight' => 'Main sight', 'activity' => 'Activity'];

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    /** Options for the day-plan picker, grouped by place, activities last. */
    public static function options(): array
    {
        $out = [];
        foreach (static::with('place')->where('is_active', true)->get()
            ->sortBy(fn (self $s) => [$s->type === 'activity' ? 1 : 0, $s->place?->sort ?? 99, $s->sort]) as $s) {
            $group = $s->type === 'activity' ? 'Activities' : ($s->place?->name ?? 'Other sights');
            $out[$group][(string) $s->id] = $s->name;
        }

        return $out;
    }
}
