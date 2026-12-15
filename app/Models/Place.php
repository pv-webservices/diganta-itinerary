<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Place extends Model
{
    protected $guarded = [];

    public function hotels(): HasMany
    {
        return $this->hasMany(Hotel::class);
    }

    public static function idFor(string $name): ?int
    {
        return static::where('name', $name)->value('id');
    }
}
