<?php

namespace App\Filament\Resources\DayBlocks\Schemas;

use App\Filament\Pages\ImageSettings;
use App\Models\Place;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DayBlockForm
{
    public static function configure(Schema $schema): Schema
    {
        $places = fn () => Place::orderBy('sort')->pluck('name', 'name');

        return $schema->components([
            Section::make('Day card')->columns(2)->schema([
                TextInput::make('name')->label('Name (for staff)')->required(),
                TextInput::make('code')->required()->unique(ignoreRecord: true)
                    ->helperText('Short id, lowercase with underscores. The automatic plan uses the built-in codes.'),
                TextInput::make('route')->label('Heading on the card')->required()->placeholder('Port Blair → Havelock'),
                TextInput::make('short')->label('Main sights (one line)')->required(),
                TextInput::make('start')->label('Start time')->placeholder('After breakfast / 5:00 – 6:00 AM'),
                Toggle::make('early_start')->label('Early start (shown as a warning)')->inline(false),
                Select::make('stay_place_id')->label('Overnight stay')->options(fn () => Place::orderBy('sort')->pluck('name', 'id'))
                    ->placeholder('No stay (departure day)'),
                ImageSettings::upload('photo', 'days')->label('Day photo')->maxSize(1024)
                    ->afterStateHydrated(function (FileUpload $component, $state) {
                        // Built-in photos are stored as bare file names (d1.jpg).
                        $component->rawState(is_string($state) ? ImageSettings::toPath($state) : $state);
                        $component->hydrateFiles();
                    })
                    ->helperText('Landscape JPG, about 1200 × 900 px (4 : 3), under 300 KB. Cropped to fit, keep the subject in the centre.'),
            ]),
            Section::make('Timeline')->schema([
                Repeater::make('timeline')->hiddenLabel()->schema([
                    TextInput::make('t')->label('When')->required()->placeholder('Morning'),
                    TextInput::make('a')->label('What happens')->required()->columnSpan(3),
                ])->columns(4)->reorderable()->defaultItems(2)->addActionLabel('Add a line'),
                Textarea::make('tip')->label('Tip for the guest')->rows(2),
            ]),
            Section::make('Ferries and inclusions')->columns(2)->schema([
                Repeater::make('ferries')->label('Ferry legs on this day')->schema([
                    Select::make('from')->options($places)->required(),
                    Select::make('to')->options($places)->required(),
                ])->columns(2)->defaultItems(0)->addActionLabel('Add a ferry'),
                TagsInput::make('inclusions')->label('Adds these "Included" lines')
                    ->helperText('e.g. Elephant Beach boat ticket (shared boat)'),
            ]),
            TextInput::make('sort')->numeric()->default(0),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }
}
