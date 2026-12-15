<?php

namespace App\Filament\Resources\Sights\Schemas;

use App\Filament\Pages\ImageSettings;
use App\Models\DayBlock;
use App\Models\Place;
use App\Models\Sight;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class SightForm
{
    /** Photo of a complimentary activity, printed on the Complimentary activities page. */
    public static function photo(): FileUpload
    {
        return ImageSettings::upload('photo', 'activities')->label('Photo')->imageEditor()
            ->helperText('Landscape JPG, about 1200 × 900 px (4 : 3), under 300 KB. Cropped to fit, keep the subject in the centre. Use the pencil to crop, × to remove.');
    }

    public static function description(): TextInput
    {
        return TextInput::make('description')->label('Short line under the photo (optional)')->maxLength(160)
            ->placeholder('e.g. 10-minute ride at Havelock, life jacket and guide included');
    }

    /** @param  string  $kind  'sight', 'activity' or 'complimentary' */
    public static function configure(Schema $schema, string $kind = 'sight'): Schema
    {
        $isSight = $kind === 'sight';

        return $schema->columns(2)->components([
            Hidden::make('type')->default($isSight ? 'sight' : 'activity'),
            TextInput::make('name')->required()->maxLength(120)->columnSpanFull(),
            Select::make('place_id')->label('Place')->options(fn () => Place::orderBy('sort')->pluck('name', 'id'))
                ->placeholder($isSight ? 'Choose a place' : 'Any island')->required($isSight),
            TextInput::make('sort')->numeric()->default(0)->helperText('Lower numbers come first.'),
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

            // Activities: complimentary switch with photo. The Complimentary section always marks them.
            ...($kind === 'complimentary'
                ? [
                    Hidden::make('is_complimentary')->default(true),
                    Section::make('Shown on the Complimentary activities page')->columnSpanFull()->columns(2)->schema([
                        static::photo()->required(), static::description(),
                    ]),
                ]
                : ($kind === 'activity'
                    ? [Section::make('Complimentary activity')->columnSpanFull()->columns(2)
                        ->description('Complimentary activities can be ticked in section 5 of an itinerary. The ticked ones print with their photo on the "Complimentary activities" page.')
                        ->schema([
                            Toggle::make('is_complimentary')->label('Complimentary (free for the guest)')->live()->columnSpanFull(),
                            static::photo()->required(fn (Get $get) => (bool) $get('is_complimentary')),
                            static::description(),
                        ])]
                    : [])),

            Toggle::make('is_active')->label('Active (shown in the list)')->default(true)->inline(false),
        ]);
    }
}
