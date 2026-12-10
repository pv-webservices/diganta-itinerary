<?php

namespace App\Filament\Resources\Places\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlacesTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort')
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('short_name')->label('Official name'),
                TextColumn::make('hotels_count')->counts('hotels')->label('Hotels'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
