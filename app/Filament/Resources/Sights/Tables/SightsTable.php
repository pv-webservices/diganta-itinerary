<?php

namespace App\Filament\Resources\Sights\Tables;

use App\Models\DayBlock;
use App\Models\Sight;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SightsTable
{
    public static function configure(Table $table): Table
    {
        $blocks = DayBlock::all(['code', 'name', 'sight_ids']);

        return $table->defaultSort('sort')
            ->modifyQueryUsing(fn ($query) => $query->orderBy('type')->orderBy('place_id'))
            ->columns([
                ImageColumn::make('photo')->label('')->disk('site')->imageHeight(36),
                TextColumn::make('name')->searchable()->wrap(),
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => Sight::TYPES[$state] ?? $state),
                TextColumn::make('place.name')->label('Place')->placeholder('Any island'),
                TextColumn::make('auto')->label('Auto-selected on')->wrap()->placeholder('Not automatic')
                    ->state(fn (Sight $r) => $blocks->filter(fn ($b) => in_array((string) $r->id, array_map('strval', $b->sight_ids ?? []), true))
                        ->pluck('name')->implode(', ') ?: null),
                IconColumn::make('is_complimentary')->boolean()->label('Complimentary'),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                SelectFilter::make('type')->options(Sight::TYPES),
                \Filament\Tables\Filters\TernaryFilter::make('is_complimentary')->label('Complimentary'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
