<?php

namespace App\Filament\Resources\Quotes\Tables;

use App\Models\Quote;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\ViewAction;
use App\Filament\Resources\Quotes\QuoteResource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class QuotesTable
{
    public static function configure(Table $table): Table
    {
        // The signed-in staff member's itineraries first, then everyone else's; newest first in each.
        return $table
            ->modifyQueryUsing(fn ($query) => $query->orderByRaw('CASE WHEN user_id = ? THEN 0 ELSE 1 END', [auth()->id()]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('quote_no')->label('Quote')->searchable()->sortable(),
                TextColumn::make('client_name')->label('Client')->searchable()
                    ->description(fn (Quote $r) => $r->client_phone),
                TextColumn::make('arrival_date')->date('d M Y')->label('Arrival')->sortable()->placeholder('No date'),
                TextColumn::make('nights')->label('Nights')->state(fn (Quote $r) => $r->nights().'N'),
                TextColumn::make('guests')->state(fn (Quote $r) => $r->adults.'A'.($r->children ? ' + '.$r->children.'C' : '').($r->infants ? ' + '.$r->infants.'I' : '')),
                TextColumn::make('total')->label('Total incl. GST')->state(fn (Quote $r) => Money::inr(Quote::totalFor($r->toArray()))),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Quote::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'confirmed' => 'success', 'sent' => 'info', 'cancelled' => 'danger', default => 'gray' }),
                TextColumn::make('user.name')->label('Made by')
                    ->color(fn (Quote $r) => $r->user_id == auth()->id() ? 'primary' : 'gray')
                    ->formatStateUsing(fn ($state, Quote $r) => $r->user_id == auth()->id() ? $state.' (you)' : $state),
                TextColumn::make('created_at')->since()->label('Created')->sortable()->toggleable(),
            ])
            ->filters([SelectFilter::make('status')->options(Quote::STATUSES)])
            ->recordActions([
                Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->url(fn (Quote $r) => route('quotes.print', $r))->openUrlInNewTab(),
                EditAction::make(),
                ViewAction::make()->visible(fn (Quote $r) => ! QuoteResource::canEdit($r)),
                static::duplicateAction(),
            ]);
    }

    /** Copy an itinerary into the signed-in staff member's own list, with a new quote number. */
    public static function duplicateAction(): ReplicateAction
    {
        return ReplicateAction::make()->label('Duplicate')
            ->excludeAttributes(['quote_no', 'status', 'user_id'])
            ->beforeReplicaSaved(function (Quote $replica) {
                $replica->quote_no = Quote::nextNumber();
                $replica->status = 'draft';
                $replica->user_id = auth()->id();
            })
            ->successRedirectUrl(fn (Quote $replica) => QuoteResource::getUrl('edit', ['record' => $replica]));
    }
}
