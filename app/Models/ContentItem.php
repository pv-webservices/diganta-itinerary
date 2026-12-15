<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentItem extends Model
{
    public const TYPES = [
        'included' => 'Included (always)',
        'excluded' => 'Not included',
        'pay_locally' => 'Pay on the spot',
        'faq' => 'Quick answer (FAQ)',
        'child' => 'Child charges (printed when the trip has children)',
    ];

    public const CONDITIONS = [
        'always' => 'Always',
        'ep' => 'Only with No meals plan',
        'cp' => 'Only with Breakfast plan',
        'bl' => 'Only with Breakfast + Lunch plan',
        'map' => 'Only with Breakfast + Dinner plan',
        'ap' => 'Only with All meals plan',
        'not_ap' => 'Unless All meals plan',
    ];

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function requiresSight(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Sight::class, 'requires_sight_id');
    }

    public function requiresPlace(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Place::class, 'requires_place_id');
    }

    /** Whether the line fits this itinerary: its sight is on a day, its place is on the route. */
    public function fits(array $sightIds, array $placeIds): bool
    {
        return (! $this->requires_sight_id || in_array((int) $this->requires_sight_id, $sightIds, true))
            && (! $this->requires_place_id || in_array((int) $this->requires_place_id, $placeIds, true));
    }

    public static function listFor(string $type, string $mealPlan): \Illuminate\Support\Collection
    {
        return static::where('type', $type)->where('is_active', true)->orderBy('sort')->get()
            ->filter(fn (self $i) => match ($i->condition) {
                'always' => true,
                'not_ap' => $mealPlan !== 'ap',
                default => $i->condition === $mealPlan,
            })->values();
    }
}
