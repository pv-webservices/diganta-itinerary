<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DayBlock extends Model
{
    protected $guarded = [];

    protected $casts = [
        'timeline' => 'array',
        'inclusions' => 'array',
        'ferries' => 'array',
        'sight_ids' => 'array',
        'early_start' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function stayPlace(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'stay_place_id');
    }
}
