<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A main sight or an activity that staff can add to a day of the itinerary. */
class Sight extends Model
{
    public const TYPES = ['sight' => 'Main sight', 'activity' => 'Activity'];

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'is_complimentary' => 'boolean'];

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    /** Options for the day-plan pickers, grouped by place, activities last. Pass a type for one list only. */
    public static function options(?string $type = null): array
    {
        $out = [];
        foreach (static::with('place')->where('is_active', true)->when($type, fn ($q) => $q->where('type', $type))->get()
            ->sortBy(fn (self $s) => [$s->type === 'activity' ? 1 : 0, $s->place?->sort ?? 99, $s->sort]) as $s) {
            $group = $s->type === 'activity' ? 'Activities' : ($s->place?->name ?? 'Other sights');
            $out[$group][(string) $s->id] = $s->name;
        }

        return $type === 'activity' ? ($out['Activities'] ?? []) : $out;
    }

    /** Active activities marked complimentary, for the Complimentary activities page of every itinerary. */
    public static function complimentary(): \Illuminate\Support\Collection
    {
        return static::where('type', 'activity')->where('is_complimentary', true)->where('is_active', true)
            ->orderBy('sort')->orderBy('name')->get();
    }

    /** Split sight ids into main sights and activities (ids as strings, as the form uses them). */
    public static function split(array $ids): array
    {
        $ids = array_values(array_map('strval', $ids));
        $activities = array_map('strval', static::whereIn('id', $ids)->where('type', 'activity')->pluck('id')->all());

        return [
            'sights' => array_values(array_diff($ids, $activities)),
            'activities' => array_values(array_intersect($ids, $activities)),
        ];
    }
}
