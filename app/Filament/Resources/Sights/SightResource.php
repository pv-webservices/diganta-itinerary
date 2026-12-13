<?php

namespace App\Filament\Resources\Sights;

use App\Filament\Resources\Sights\Pages\CreateSight;
use App\Filament\Resources\Sights\Pages\EditSight;
use App\Filament\Resources\Sights\Pages\ListSights;
use App\Filament\Resources\Sights\Schemas\SightForm;
use App\Filament\Resources\Sights\Tables\SightsTable;
use App\Models\Sight;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SightResource extends Resource
{
    protected static ?string $model = Sight::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|\UnitEnum|null $navigationGroup = 'Content library';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Sight or activity';

    protected static ?string $pluralModelLabel = 'Sights & activities';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function form(Schema $schema): Schema
    {
        return SightForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SightsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSights::route('/'),
            'create' => CreateSight::route('/create'),
            'edit' => EditSight::route('/{record}/edit'),
        ];
    }
}
