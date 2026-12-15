<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Quote extends Model
{
    public const MEAL_PLANS = [
        'ep' => 'No meals (room only)',
        'cp' => 'Breakfast only',
        'bl' => 'Breakfast + Lunch',
        'map' => 'Breakfast + Dinner',
        'ap' => 'All meals (Breakfast, Lunch, Dinner)',
    ];

    public const PRICE_BASIS = [
        'per_person' => 'Per person (adult)',
        'per_couple' => 'Per couple',
        'total' => 'Total for the group',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'sent' => 'Sent',
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
    ];

    protected $guarded = [];

    protected $casts = [
        'arrival_date' => 'date',
        'departure_date' => 'date',
        'total_nights' => 'integer',
        'stays' => 'array',
        'addons' => 'array',
        'hotels' => 'array',
        'days' => 'array',
        'complimentary' => 'boolean',
        'complimentary_ids' => 'array',
        'gst_pct' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (Quote $q) {
            $q->user_id ??= auth()->id();
            if (blank($q->quote_no)) {
                $q->quote_no = static::nextNumber($q->user_id ? User::find($q->user_id) : null);
            }
        });
    }

    /** Quote number: DTPL-<staff initials><yy>-<running no. from 50001>, e.g. DTPL-YK26-50001. */
    public static function nextNumber(?User $by = null): string
    {
        $by ??= auth()->user();
        $code = $by ? $by->initials() : 'DT';
        $last = static::pluck('quote_no')
            ->map(fn ($no) => preg_match('/^DTPL-[A-Z]+\d{2}-(\d+)$/', (string) $no, $m) ? (int) $m[1] : 0)
            ->max();

        return 'DTPL-'.$code.now()->format('y').'-'.max(50001, (int) $last + 1);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function routePreset(): BelongsTo
    {
        return $this->belongsTo(RoutePreset::class);
    }

    public function nights(): int
    {
        return (int) collect($this->stays ?? [])->sum('nights');
    }

    public function departureDate(): ?Carbon
    {
        return $this->departure_date ?? $this->arrival_date?->copy()->addDays($this->nights());
    }

    /** Group price before GST, from the staff's price inputs. */
    public static function baseFor(array $q): int
    {
        $adults = (int) ($q['adults'] ?? 0);
        $children = (int) ($q['children'] ?? 0);
        $amount = (int) ($q['amount'] ?? 0);
        $child = (int) ($q['child_amount'] ?? 0);

        $gross = match ($q['price_basis'] ?? 'per_person') {
            'per_couple' => $amount * (int) ceil($adults / 2) + $child * $children,
            'total' => $amount,
            default => $amount * $adults + $child * $children,
        };

        if (($q['gst_mode'] ?? 'extra') === 'included') {
            return (int) round($gross / (1 + ((float) ($q['gst_pct'] ?? 5)) / 100));
        }

        return $gross;
    }

    public static function totalFor(array $q): int
    {
        $base = static::baseFor($q);

        return $base + (int) round($base * ((float) ($q['gst_pct'] ?? 5)) / 100);
    }
}
