<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hotel extends Model
{
    public const CATEGORIES = [
        'standard' => 'Standard',
        'deluxe' => 'Deluxe',
        'superior' => 'Superior',
        'uncategorised' => 'Uncategorised',
    ];

    protected $guarded = [];

    protected $casts = [
        'room_types' => 'array',
        'is_active' => 'boolean',
    ];

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }
}
