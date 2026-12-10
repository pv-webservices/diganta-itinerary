<?php

namespace App\Filament\Resources\RoutePresets\Tables;

use App\Models\RoutePreset;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoutePresetsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('addons')->badge()->formatStateUsing(fn ($state) => RoutePreset::ADDONS[$state] ?? $state),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->recordActions([EditAction::make(), ReplicateAction::make()->label('Copy')]);
    }
}
