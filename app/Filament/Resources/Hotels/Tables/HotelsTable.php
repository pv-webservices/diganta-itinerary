<?php

namespace App\Filament\Resources\Hotels\Tables;

use App\Models\Hotel;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HotelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('place.name')->label('Island')->sortable(),
                TextColumn::make('category')->badge()
                    ->formatStateUsing(fn ($state) => Hotel::CATEGORIES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'superior' => 'success', 'deluxe' => 'info', 'standard' => 'gray', default => 'warning' }),
                TextColumn::make('room_types')->badge()->separator(','),
                TextColumn::make('sort')->sortable(),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                SelectFilter::make('place')->relationship('place', 'name'),
                SelectFilter::make('category')->options(Hotel::CATEGORIES),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
