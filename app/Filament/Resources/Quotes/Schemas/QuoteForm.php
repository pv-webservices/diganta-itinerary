<?php

namespace App\Filament\Resources\Quotes\Schemas;

use App\Models\DayBlock;
use App\Models\Hotel;
use App\Models\Place;
use App\Models\Quote;
use App\Models\RoutePreset;
use App\Models\Sight;
use App\Services\ItineraryBuilder;
use App\Support\Money;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class QuoteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('1. Guest & dates')->columns(4)->schema([
                TextInput::make('client_name')->label('Client name')->required()->columnSpan(2)
                    ->placeholder('e.g. Mr. Hitesh Shah & family'),
                TextInput::make('client_phone')->label('Phone')->tel()->columnSpan(2),
                DatePicker::make('arrival_date')->label('Arrival date (optional)')->native(false)
                    ->displayFormat('d M Y')->live()
                    ->requiredWith('departure_date')
                    ->validationMessages(['required_with' => 'Add the arrival date too, or clear the departure date.'])
                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                        if ($state && $get('departure_date') && Carbon::parse($get('departure_date'))->lte(Carbon::parse($state))) {
                            $set('departure_date', null);
                        }
                        static::syncNights($get, $set);
                    }),
                DatePicker::make('departure_date')->label('Departure date (optional)')->native(false)
                    ->displayFormat('d M Y')->live()
                    ->minDate(fn (Get $get) => $get('arrival_date') ? Carbon::parse($get('arrival_date'))->addDay() : null)
                    ->requiredWith('arrival_date')->after('arrival_date')
                    ->validationMessages([
                        'after' => 'Departure must be after the arrival date.',
                        'required_with' => 'Add the departure date too, or clear the arrival date.',
                    ])
                    ->afterStateUpdated(fn (Get $get, Set $set) => static::syncNights($get, $set)),
                TextInput::make('total_nights')->label('Total nights')->integer()->minValue(1)->maxValue(30)->required()
                    ->default(4)->live(onBlur: true)
                    ->disabled(fn (Get $get) => static::datesNights($get) !== null)->dehydrated()
                    ->helperText(fn (Get $get) => static::datesNights($get) !== null
                        ? 'Counted from the dates: every night up to the day before departure.'
                        : 'Required when there are no dates.'),
                Text::make(fn (Get $get) => static::tripLength($get))->columnSpan(1),
                TextInput::make('adults')->label('Adults')->integer()->minValue(1)->default(2)->required()
                    ->live(onBlur: true),
                TextInput::make('children')->label('Children (below 12 years)')->integer()->minValue(0)->default(0)
                    ->live(onBlur: true),
                TextInput::make('children_ages')->label('Child ages (each below 12)')->placeholder('e.g. 8, 5')->columnSpan(2)
                    ->visible(fn (Get $get) => (int) $get('children') > 0)
                    ->required(fn (Get $get) => (int) $get('children') > 0)
                    ->helperText('One age per child, separated by commas. Guests aged 12 or more count as adults.')
                    ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                        $msg = static::childAgesError((string) $value, (int) $get('children'));
                        if ($msg) {
                            $fail($msg);
                        }
                    }),
            ]),

            Section::make('2. Route & stay')->columns(3)->schema([
                Select::make('route_preset_id')->label('Route')->columnSpan(2)
                    ->options(fn (Get $get) => static::routeOptions($get))
                    ->placeholder('Custom (set nights below)')
                    ->helperText(fn (Get $get) => static::tripNights($get) !== null
                        ? 'Showing routes with '.static::tripNights($get).' nights. Choose Custom for anything else.'
                        : 'Enter the total nights (or the dates) first to see the routes that fit.')
                    ->live()
                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                        $p = $state ? RoutePreset::find($state) : null;
                        if (! $p) {
                            $set('addons', []);

                            return;
                        }
                        $set('stays', $p->stays);
                        $set('addons', $p->addons ?? []);
                        if ($p->title) {
                            $set('title', $p->title);
                        }
                        static::rebuild($get, $set, $p->day_codes ?: null);
                    }),
                Select::make('category')->label('Hotel category')->options(Hotel::CATEGORIES)->default('deluxe')->required()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => $set('hotels', app(ItineraryBuilder::class)
                        ->hotels($get('stays') ?? [], $get('category'), static::mealPlans($get('hotels'))))),

                Repeater::make('stays')->label('Nights per place')->columnSpan(2)
                    ->disabled(fn (Get $get) => filled($get('route_preset_id')))->dehydrated()
                    ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                        $msg = static::nightsError($get, (array) $value);
                        if ($msg) {
                            $fail($msg);
                        }
                    })
                    ->schema([
                        Select::make('place_id')->label('Place')->options(fn () => Place::orderBy('sort')->pluck('name', 'id'))->required()
                            ->live()->afterStateUpdated(fn (Get $get, Set $set) => static::rebuild($get, $set, null, '../../')),
                        TextInput::make('nights')->numeric()->minValue(0)->required()
                            ->live(onBlur: true)->afterStateUpdated(fn (Get $get, Set $set) => static::rebuild($get, $set, null, '../../')),
                    ])
                    ->columns(2)->reorderable(false)->addActionLabel('Add a place')
                    ->default(fn () => static::defaultStays())
                    ->helperText(fn (Get $get) => filled($get('route_preset_id'))
                        ? 'Nights are fixed by the route. Choose "Custom" as the route to change them.'
                        : 'The nights must add up to the total nights. Neil with 0 nights = day visit on the way back from Havelock.'),
                Hidden::make('addons')->default([]),
                Text::make(fn (Get $get) => static::summary($get))->columnSpanFull(),
            ]),

            Section::make('3. Hotels & meals')->description('Suggested from the category. Pick 1 to 3 hotels per place; they print as "A / B / C". Set the meal plan for each place.')
                ->schema([
                    Repeater::make('hotels')->hiddenLabel()->schema([
                        Select::make('place_id')->label('Place')->options(fn () => Place::orderBy('sort')->pluck('name', 'id'))->required()->live(),
                        Select::make('hotel_ids')->label('Hotels')->multiple()->maxItems(3)->columnSpan(2)->live()
                            ->options(fn (Get $get) => Hotel::where('place_id', $get('place_id'))->where('is_active', true)
                                ->orderBy('category')->orderBy('sort')->get()
                                ->mapWithKeys(fn ($h) => [(string) $h->id => $h->name.' · '.(Hotel::CATEGORIES[$h->category] ?? '')])),
                        Select::make('room')->label('Room type')->native(false)->selectablePlaceholder(false)
                            ->default('AC Room')->options(fn (Get $get) => static::roomOptions($get)),
                        Select::make('meal_plan')->label('Meal plan')->native(false)->selectablePlaceholder(false)->required()
                            ->options(Quote::MEAL_PLANS)->default('cp'),
                    ])->columns(5)->reorderable(false)->addActionLabel('Add a place')
                        ->default(fn () => app(ItineraryBuilder::class)->hotels(static::defaultStays(), 'deluxe')),
                ]),

            Section::make('4. Day plan')->description('Built automatically from the route. Change a day, drag to reorder, and set the main sights, activities and a note for each day.')
                ->schema([
                    Repeater::make('days')->hiddenLabel()->schema([
                        Select::make('code')->label('Day')->required()->columnSpan(2)
                            ->options(fn () => DayBlock::where('is_active', true)->orderBy('sort')->pluck('name', 'code'))
                            ->live()->afterStateUpdated(function ($state, Set $set) {
                                $auto = app(ItineraryBuilder::class)->sightsFor($state);
                                $set('sights', $auto['sights']);
                                $set('activities', $auto['activities']);
                            }),
                        Select::make('sights')->label('Main sights')->multiple()->searchable()->columnSpan(2)
                            ->options(fn () => Sight::options('sight'))->placeholder('None'),
                        Select::make('activities')->label('Activities')->multiple()->searchable()->columnSpan(2)
                            ->options(fn () => Sight::options('activity'))->placeholder('None'),
                        Textarea::make('note')->label('Note for this day')->rows(2)->maxLength(300)->columnSpanFull()
                            ->placeholder('Optional. Printed on this day only, e.g. Candle-light dinner tonight.'),
                    ])
                    ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                        if ($msg = static::dayPlanError($get, (array) $value)) {
                            $fail($msg);
                        }
                    })
                    ->columns(6)->reorderableWithDragAndDrop()->addActionLabel('Add a day')
                    ->itemLabel(fn (array $state) => DayBlock::where('code', $state['code'] ?? '')->value('route'))
                    ->default(fn () => app(ItineraryBuilder::class)->days(static::defaultStays())['days']),
                    Hidden::make('plan_warnings')->dehydrated(false),
                ]),

            Section::make('5. Complimentary activities')
                ->description('Free activities for this guest. Only the ones ticked here are printed, on their own page after the day-by-day plan.')
                ->schema([
                    Toggle::make('complimentary')->label('Give complimentary activities')->live()
                        ->afterStateUpdated(function ($state, Get $get, Set $set) {
                            if ($state && blank($get('complimentary_ids'))) {
                                $set('complimentary_ids', array_map('strval', Sight::complimentary()->pluck('id')->all()));
                            }
                        }),
                    CheckboxList::make('complimentary_ids')->label('Choose the activities')->columns(3)
                        ->options(fn () => Sight::complimentary()->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => $n])->all())
                        ->visible(fn (Get $get) => (bool) $get('complimentary'))
                        ->required(fn (Get $get) => (bool) $get('complimentary'))
                        ->validationMessages(['required' => 'Tick at least one activity, or switch complimentary activities off.'])
                        ->helperText('The list comes from Content library → Complimentary activities.'),
                ]),

            Section::make('6. Notes for the whole trip')->schema([
                Textarea::make('notes')->hiddenLabel()->rows(3)->maxLength(700)
                    ->placeholder('Optional. Anything the guest should know, e.g. Honeymoon decoration arranged on Day 2.')
                    ->helperText('Printed in the itinerary only when filled.'),
            ]),

            Section::make('7. Price')->columns(4)->schema([
                Select::make('price_basis')->label('Price is')->options(Quote::PRICE_BASIS)->default('per_person')->required()->live(),
                TextInput::make('amount')->label(fn (Get $get) => match ($get('price_basis')) {
                    'per_couple' => 'Amount per couple (₹)', 'total' => 'Total amount (₹)', default => 'Amount per adult (₹)',
                })->numeric()->minValue(0)->required()->live(onBlur: true),
                TextInput::make('child_amount')->label('Per child (₹)')->numeric()->minValue(0)->live(onBlur: true)
                    ->visible(fn (Get $get) => (int) $get('children') > 0 && $get('price_basis') !== 'total'),
                Select::make('gst_mode')->label('GST')->options(['extra' => 'Extra on top', 'included' => 'Included in amount'])->default('extra')->live(),
                TextInput::make('gst_pct')->label('GST %')->numeric()->default(5)->live(onBlur: true),
                TextInput::make('paid')->label('Paid so far (₹)')->numeric()->default(0),
                Text::make(fn (Get $get) => static::priceSummary($get))->columnSpan(1),
            ]),

            Section::make('8. Extras')->collapsed()->columns(3)->schema([
                TextInput::make('title')->label('Trip title on cover')->placeholder('Heritage, Islands & Hidden Wonders'),
                TextInput::make('package_type')->placeholder('Auto: Family / Couple / Group Package'),
                TextInput::make('valid_days')->label('Quote valid for (days)')->numeric()->default(7),
                TextInput::make('vehicle')->columnSpan(2)->placeholder('Private AC car (sedan/SUV as per group size), point-to-point as per itinerary'),
                Select::make('status')->options(Quote::STATUSES)->default('draft'),

            ]),
        ]);
    }

    /** Nights between the arrival and departure dates (every night up to the day before departure), or null. */
    public static function datesNights(Get $get, string $p = ''): ?int
    {
        $a = $get($p.'arrival_date');
        $d = $get($p.'departure_date');
        if (! $a || ! $d) {
            return null;
        }
        $n = (int) Carbon::parse($a)->startOfDay()->diffInDays(Carbon::parse($d)->startOfDay(), false);

        return $n > 0 ? $n : null;
    }

    /** Trip length: from the dates when both are set, else the Total nights field. */
    public static function tripNights(Get $get, string $p = ''): ?int
    {
        $n = static::datesNights($get, $p) ?? (int) $get($p.'total_nights');

        return $n > 0 ? $n : null;
    }

    public static function syncNights(Get $get, Set $set): void
    {
        if (($n = static::datesNights($get)) !== null) {
            $set('total_nights', $n);
        }
    }

    public static function tripLength(Get $get): string
    {
        $n = static::tripNights($get);

        return $n ? "Trip: {$n} Night".($n == 1 ? '' : 's').' / '.($n + 1).' Days' : '';
    }

    /** Fill blanks that the database does not allow (e.g. a cleared Children box) before saving. */
    public static function normalize(array $data): array
    {
        foreach (['children' => 0, 'paid' => 0, 'gst_pct' => 5, 'valid_days' => 7, 'gst_mode' => 'extra',
            'status' => 'draft', 'price_basis' => 'per_person', 'amount' => 0, 'category' => 'deluxe'] as $k => $default) {
            if (array_key_exists($k, $data) && blank($data[$k])) {
                $data[$k] = $default;
            }
        }
        if (array_key_exists('complimentary', $data) && ! $data['complimentary']) {
            $data['complimentary_ids'] = null;
        }
        if ((int) ($data['children'] ?? 0) === 0) {
            $data['children_ages'] = null;
        }
        $data['stays'] = array_values($data['stays'] ?? []);
        $data['addons'] = $data['addons'] ?? [];
        // Plainest meal plan of the trip, kept for lists and reports.
        $rank = array_flip(array_keys(Quote::MEAL_PLANS));
        $plans = collect($data['hotels'] ?? [])->pluck('meal_plan')->filter()->sortBy(fn ($p) => $rank[$p] ?? 1);
        $data['meal_plan'] = $plans->first() ?? 'cp';

        return $data;
    }

    /** Meal plan per place already chosen in the hotel rows (place_id => plan). */
    public static function mealPlans(?array $hotels): array
    {
        return collect($hotels ?? [])->filter(fn ($h) => filled($h['place_id'] ?? null))
            ->mapWithKeys(fn ($h) => [(int) $h['place_id'] => $h['meal_plan'] ?? 'cp'])->all();
    }

    /** Active routes with the trip's number of nights (all routes until it is known), plus the chosen one. */
    public static function routeOptions(Get $get): array
    {
        $n = static::tripNights($get);

        return RoutePreset::where('is_active', true)->orderBy('sort')->get()
            ->filter(fn (RoutePreset $r) => $n === null || $r->totalNights() === $n || $r->id == $get('route_preset_id'))
            ->pluck('name', 'id')->all();
    }

    public static function nightsError(Get $get, array $stays): ?string
    {
        $n = static::tripNights($get);
        if ($n === null) {
            return null;
        }
        $sum = collect($stays)->sum(fn ($s) => (int) ($s['nights'] ?? 0));
        if ($sum === $n) {
            return null;
        }
        $what = static::datesNights($get) !== null
            ? Carbon::parse($get('arrival_date'))->format('d M').' to '.Carbon::parse($get('departure_date'))->format('d M Y').' is'
            : 'Total nights is';

        return "The nights add up to {$sum}, but {$what} {$n} night".($n == 1 ? '' : 's').'. Change the nights per place.';
    }

    /**
     * The day plan must match the trip: nights + 1 days, and the same nights in each place as "Nights per place",
     * so the cover, the tables, the hotel nights and the day cards all show the same counts.
     */
    public static function dayPlanError(Get $get, array $days): ?string
    {
        $nights = static::tripNights($get);
        if ($nights === null) {
            return null;
        }
        $days = array_values(array_filter($days, fn ($d) => filled($d['code'] ?? null)));
        if (count($days) !== $nights + 1) {
            return 'The day plan has '.count($days).' days, but a '.$nights.'-night trip has '.($nights + 1)
                .' days. Add or remove days, or pick the route again to rebuild the plan.';
        }
        $places = Place::pluck('name', 'id');
        $stayOf = DayBlock::whereIn('code', array_column($days, 'code'))->pluck('stay_place_id', 'code');
        $plan = [];
        foreach ($days as $d) {
            if ($id = $stayOf[$d['code']] ?? null) {
                $plan[$id] = ($plan[$id] ?? 0) + 1;
            }
        }
        $want = [];
        foreach ($get('stays') ?? [] as $s) {
            if (filled($s['place_id'] ?? null) && (int) ($s['nights'] ?? 0) > 0) {
                $want[$s['place_id']] = ($want[$s['place_id']] ?? 0) + (int) $s['nights'];
            }
        }
        foreach (array_unique([...array_keys($want), ...array_keys($plan)]) as $id) {
            $a = $plan[$id] ?? 0;
            $b = $want[$id] ?? 0;
            if ($a !== $b) {
                return 'The day plan has '.$a.' night'.($a == 1 ? '' : 's').' in '.($places[$id] ?? 'a place').', but Nights per place says '.$b
                    .'. Change the days so each night is in the right place.';
            }
        }
        $last = end($days);
        if ($stayOf[$last['code']] ?? null) {
            return 'The last day should be the departure day (no overnight stay).';
        }

        return null;
    }

    public static function childAgesError(string $value, int $children): ?string
    {
        $parts = array_values(array_filter(array_map('trim', preg_split('/[,\s\/]+/', $value)), fn ($v) => $v !== ''));
        foreach ($parts as $age) {
            if (! ctype_digit($age)) {
                return 'Enter ages as whole numbers, e.g. 8, 5.';
            }
            if ((int) $age >= 12) {
                return "Age {$age} is 12 or above: count that guest as an adult.";
            }
        }
        if ($children > 0 && count($parts) !== $children) {
            return "Enter {$children} age".($children == 1 ? '' : 's').' (one per child). You entered '.count($parts).'.';
        }

        return null;
    }

    /** Room types of the chosen hotels (or of all hotels in the place), plus the saved value. */
    public static function roomOptions(Get $get): array
    {
        $hotels = Hotel::whereIn('id', $get('hotel_ids') ?: [])->get();
        if ($hotels->isEmpty() && $get('place_id')) {
            $hotels = Hotel::where('place_id', $get('place_id'))->where('is_active', true)->get();
        }
        $types = $hotels->pluck('room_types')->flatten()->filter()->prepend('AC Room');
        if (filled($get('room'))) {
            $types->push($get('room'));
        }

        return $types->unique()->values()->mapWithKeys(fn ($t) => [$t => $t])->all();
    }

    public static function defaultStays(): array
    {
        return [
            ['place_id' => Place::idFor('Port Blair'), 'nights' => 2],
            ['place_id' => Place::idFor('Havelock'), 'nights' => 1],
            ['place_id' => Place::idFor('Neil'), 'nights' => 1],
        ];
    }

    /** Regenerate the day plan and hotel suggestions after route, nights or add-ons change. */
    public static function rebuild(Get $get, Set $set, ?array $fixedCodes = null, string $p = ''): void
    {
        $b = app(ItineraryBuilder::class);
        $stays = array_values(array_filter($get($p.'stays') ?? [], fn ($s) => filled($s['place_id'] ?? null)));
        if ($fixedCodes) {
            $set($p.'days', $b->presetDays($fixedCodes));
            $set($p.'plan_warnings', '');
        } else {
            $r = $b->days($stays, $get($p.'addons') ?? []);
            $set($p.'days', $r['days']);
            $set($p.'plan_warnings', implode(' ', $r['warnings']));
        }
        $set($p.'hotels', $b->hotels($stays, $get($p.'category') ?: 'deluxe', static::mealPlans($get($p.'hotels'))));
    }

    public static function summary(Get $get): string
    {
        $nights = collect($get('stays') ?? [])->sum(fn ($s) => (int) ($s['nights'] ?? 0));
        $out = "{$nights} Nights / ".($nights + 1).' Days';
        if ($get('arrival_date')) {
            $a = Carbon::parse($get('arrival_date'));
            $out .= ' · '.$a->format('d M').' – '.$a->copy()->addDays($nights)->format('d M Y');
        }
        $trip = static::tripNights($get);
        if ($trip !== null && $trip !== $nights) {
            $out .= " · ⚠ The trip is {$trip} nights";
        }
        $days = count($get('days') ?? []);
        if ($days && $days !== $nights + 1) {
            $out .= " · ⚠ Day plan has {$days} days, expected ".($nights + 1);
        }
        if ($w = $get('plan_warnings')) {
            $out .= ' · ⚠ '.$w;
        }

        return $out;
    }

    public static function priceSummary(Get $get): string
    {
        $q = [
            'adults' => $get('adults'), 'children' => $get('children'), 'amount' => $get('amount'),
            'child_amount' => $get('child_amount'), 'price_basis' => $get('price_basis'),
            'gst_mode' => $get('gst_mode'), 'gst_pct' => $get('gst_pct'),
        ];

        return 'Group total with GST: '.Money::inr(Quote::totalFor($q));
    }
}
