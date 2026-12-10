<?php

namespace App\Filament\Resources\RoutePresets;

use App\Filament\Resources\RoutePresets\Pages\CreateRoutePreset;
use App\Filament\Resources\RoutePresets\Pages\EditRoutePreset;
use App\Filament\Resources\RoutePresets\Pages\ListRoutePresets;
use App\Filament\Resources\RoutePresets\Schemas\RoutePresetForm;
use App\Filament\Resources\RoutePresets\Tables\RoutePresetsTable;
use App\Models\RoutePreset;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RoutePresetResource extends Resource
{
    protected static ?string $model = RoutePreset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|\UnitEnum|null $navigationGroup = 'Content library';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Route';

    protected static ?string $pluralModelLabel = 'Routes';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function form(Schema $schema): Schema
    {
        return RoutePresetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RoutePresetsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoutePresets::route('/'),
            'create' => CreateRoutePreset::route('/create'),
            'edit' => EditRoutePreset::route('/{record}/edit'),
        ];
    }
}
