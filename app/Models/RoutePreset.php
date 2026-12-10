<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoutePreset extends Model
{
    public const ADDONS = [
        'ross_northbay' => 'Ross & North Bay Island',
        'baratang' => 'Baratang limestone caves',
        'elephant' => 'Elephant Beach (Havelock)',
    ];

    protected $guarded = [];

    protected $casts = [
        'stays' => 'array',
        'addons' => 'array',
        'day_codes' => 'array',
        'is_active' => 'boolean',
    ];

    public function totalNights(): int
    {
        return (int) collect($this->stays)->sum('nights');
    }
}
