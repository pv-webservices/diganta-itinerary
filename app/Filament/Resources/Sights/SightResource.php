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
use Illuminate\Database\Eloquent\Builder;

/** Main sights (places to see). Activities have their own sections. */
class SightResource extends Resource
{
    protected static ?string $model = Sight::class;

    /** The kind of rows this section lists: 'sight', 'activity' or 'complimentary'. */
    public const KIND = 'sight';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|\UnitEnum|null $navigationGroup = 'Content library';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Main sight';

    protected static ?string $pluralModelLabel = 'Main sights';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function getEloquentQuery(): Builder
    {
        return match (static::KIND) {
            'complimentary' => parent::getEloquentQuery()->where('type', 'activity')->where('is_complimentary', true),
            default => parent::getEloquentQuery()->where('type', static::KIND),
        };
    }

    public static function form(Schema $schema): Schema
    {
        return SightForm::configure($schema, static::KIND);
    }

    public static function table(Table $table): Table
    {
        return SightsTable::configure($table, static::KIND);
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
