<?php

namespace App\Filament\Resources\DayBlocks;

use App\Filament\Resources\DayBlocks\Pages\CreateDayBlock;
use App\Filament\Resources\DayBlocks\Pages\EditDayBlock;
use App\Filament\Resources\DayBlocks\Pages\ListDayBlocks;
use App\Filament\Resources\DayBlocks\Schemas\DayBlockForm;
use App\Filament\Resources\DayBlocks\Tables\DayBlocksTable;
use App\Models\DayBlock;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DayBlockResource extends Resource
{
    protected static ?string $model = DayBlock::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|\UnitEnum|null $navigationGroup = 'Content library';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Day plan';

    protected static ?string $pluralModelLabel = 'Day plans';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public static function form(Schema $schema): Schema
    {
        return DayBlockForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DayBlocksTable::configure($table);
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
            'index' => ListDayBlocks::route('/'),
            'create' => CreateDayBlock::route('/create'),
            'edit' => EditDayBlock::route('/{record}/edit'),
        ];
    }
}
