<?php

namespace App\Filament\Resources\DayBlocks\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DayBlocksTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->searchable()->wrap(),
                TextColumn::make('code')->color('gray')->searchable(),
                TextColumn::make('short')->label('Main sights')->wrap(),
                TextColumn::make('stayPlace.name')->label('Stay'),
                IconColumn::make('early_start')->boolean()->label('Early'),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
                ReplicateAction::make()->label('Copy')
                    ->mutateRecordDataUsing(function (array $data) {
                        $data['code'] = $data['code'].'_copy';
                        $data['name'] = $data['name'].' (copy)';
                        return $data;
                    }),
            ]);
    }
}
