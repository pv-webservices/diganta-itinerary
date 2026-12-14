<?php

namespace App\Filament\Resources\Sights\Schemas;

use App\Filament\Pages\ImageSettings;
use App\Models\DayBlock;
use App\Models\Place;
use App\Models\Sight;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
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
            Section::make('Complimentary activity')->columnSpanFull()->columns(2)
                ->visible(fn (Get $get) => $get('type') === 'activity')
                ->description('Complimentary activities are printed with their photo on the "Complimentary activities" page of every itinerary.')
                ->schema([
                    Toggle::make('is_complimentary')->label('Complimentary (free for the guest)')->live()->columnSpanFull(),
                    ImageSettings::upload('photo', 'activities')->label('Photo')->maxSize(1024)
                        ->required(fn (Get $get) => (bool) $get('is_complimentary'))
                        ->helperText('Landscape JPG, about 1200 × 900 px (4 : 3), under 300 KB. Cropped to fit, keep the subject in the centre.'),
                    TextInput::make('description')->label('Short line under the photo (optional)')->maxLength(160)
                        ->placeholder('e.g. 10-minute ride at Havelock, life jacket and guide included'),
                ]),
            TextInput::make('sort')->numeric()->default(0),
            Toggle::make('is_active')->label('Active (shown in the list)')->default(true)->inline(false),
        ]);
    }
}
