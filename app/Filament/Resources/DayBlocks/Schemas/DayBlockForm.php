<?php

namespace App\Filament\Resources\DayBlocks\Schemas;

use App\Filament\Pages\ImageSettings;
use App\Models\Place;
use App\Models\Sight;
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
                TextInput::make('short')->label('Short summary (for staff, not printed)'),
                Select::make('sight_ids')->label('Main sights & activities selected automatically')->multiple()->searchable()
                    ->options(fn () => Sight::options())->columnSpanFull()
                    ->helperText('Printed on this day in place of the Afternoon / Evening lines. Staff can remove them or add more for each itinerary. Manage the lists under Content library → Main sights and Activities.'),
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
