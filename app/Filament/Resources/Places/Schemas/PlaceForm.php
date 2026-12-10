<?php

namespace App\Filament\Resources\Places\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PlaceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->helperText('As shown on the itinerary, e.g. Havelock'),
            TextInput::make('short_name')->label('Official name')->placeholder('e.g. Swaraj Dweep'),
            TextInput::make('sort')->numeric()->default(0),
        ]);
    }
}
