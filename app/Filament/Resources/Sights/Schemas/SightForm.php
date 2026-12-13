<?php

namespace App\Filament\Resources\Sights\Schemas;

use App\Models\DayBlock;
use App\Models\Place;
use App\Models\Sight;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class SightForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->required()->maxLength(120)->columnSpanFull(),
            Select::make('type')->options(Sight::TYPES)->default('sight')->required()->live(),
            Select::make('place_id')->label('Place')->options(fn () => Place::orderBy('sort')->pluck('name', 'id'))
                ->placeholder(fn (Get $get) => $get('type') === 'activity' ? 'Any island' : 'Choose a place')
                ->required(fn (Get $get) => $get('type') === 'sight'),
            Select::make('auto_days')->label('Select automatically on these day plans')->multiple()->columnSpanFull()
                ->options(fn () => DayBlock::where('is_active', true)->orderBy('sort')->pluck('name', 'code'))
                ->helperText('New itineraries get it ticked on these days. Staff can still remove it or add it to any day.')
                ->afterStateHydrated(fn (Select $component, ?Sight $record) => $component->state($record
                    ? DayBlock::all()->filter(fn ($b) => in_array((string) $record->id, array_map('strval', $b->sight_ids ?? []), true))->pluck('code')->values()->all()
                    : []))
                ->dehydrated(false)
                ->saveRelationshipsUsing(function (Sight $record, $state) {
                    foreach (DayBlock::all() as $b) {
                        $ids = array_map('strval', $b->sight_ids ?? []);
                        $has = in_array((string) $record->id, $ids, true);
                        $want = in_array($b->code, $state ?? [], true);
                        if ($has !== $want) {
                            $b->update(['sight_ids' => array_values($want ? [...$ids, (string) $record->id]
                                : array_diff($ids, [(string) $record->id]))]);
                        }
                    }
                }),
            TextInput::make('sort')->numeric()->default(0),
            Toggle::make('is_active')->label('Active (shown in the list)')->default(true)->inline(false),
        ]);
    }
}
