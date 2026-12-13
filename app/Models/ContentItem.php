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
