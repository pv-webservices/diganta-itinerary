<?php

namespace App\Filament\Resources\RoutePresets\Schemas;

use App\Models\DayBlock;
use App\Models\Place;
use App\Models\RoutePreset;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoutePresetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required()->placeholder('6N · Port Blair 3N + Havelock 2N + Neil 1N'),
                TextInput::make('title')->label('Trip title on the cover')->placeholder('Heritage, Islands & Hidden Wonders'),
            ]),
            Section::make('Nights per place')->description('In travel order. Neil with 0 nights means a day visit.')->schema([
                Repeater::make('stays')->hiddenLabel()->schema([
                    Select::make('place_id')->label('Place')->options(fn () => Place::orderBy('sort')->pluck('name', 'id'))->required(),
                    TextInput::make('nights')->numeric()->minValue(0)->required(),
                ])->columns(2)->reorderable()->addActionLabel('Add a place'),
                CheckboxList::make('addons')->label('Add-ons ticked by default')->options(RoutePreset::ADDONS)->columns(3),
            ]),
            Section::make('Fixed day plan (optional)')
                ->description('Leave empty to build the plan automatically. Fill it for routes the automatic plan does not cover, e.g. Long Island or Diglipur.')
                ->collapsed()
                ->schema([
                    Repeater::make('day_codes')->hiddenLabel()->simple(
                        Select::make('code')->options(fn () => DayBlock::where('is_active', true)->orderBy('sort')->pluck('name', 'code'))->required()
                    )->reorderable()->defaultItems(0)->addActionLabel('Add a day'),
                ]),
            TextInput::make('sort')->numeric()->default(0),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }
}
