<?php

namespace App\Filament\Resources\ContentItems\Tables;

use App\Models\ContentItem;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class ContentItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort')
            ->defaultGroup(Group::make('type')->getTitleFromRecordUsing(fn (ContentItem $record) => ContentItem::TYPES[$record->type] ?? $record->type))
            ->columns([
                TextColumn::make('text')->wrap()->searchable(),
                TextColumn::make('detail')->wrap()->color('gray'),
                TextColumn::make('condition')->label('Show')->formatStateUsing(fn ($state) => ContentItem::CONDITIONS[$state] ?? $state),
                TextColumn::make('needs')->label('Only when')->placeholder('Any itinerary')->wrap()
                    ->state(fn (ContentItem $r) => collect([$r->requiresSight?->name, $r->requiresPlace?->name])->filter()->implode(' · ') ?: null),
                TextColumn::make('sort'),
                IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([SelectFilter::make('type')->options(ContentItem::TYPES)])
            ->recordActions([EditAction::make()]);
    }
}
