<?php

namespace App\Filament\Resources\Hotels\Schemas;

use App\Models\Hotel;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class HotelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            Select::make('place_id')->label('Island / place')->relationship('place', 'name')->required(),
            Select::make('category')->options(Hotel::CATEGORIES)->required()->default('deluxe'),
            TagsInput::make('room_types')->label('Room types')->placeholder('e.g. Deluxe Room, Sea View Room')
                ->helperText('Staff can pick one of these on a quote.'),
            TextInput::make('note')->label('Short note')->placeholder('e.g. Beach side resort'),
            TextInput::make('sort')->numeric()->default(0)->helperText('Lower numbers are suggested first.'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }
}
