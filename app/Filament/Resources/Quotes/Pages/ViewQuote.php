<?php

namespace App\Filament\Resources\Quotes\Pages;

use App\Filament\Resources\Quotes\QuoteResource;
use App\Filament\Resources\Quotes\Tables\QuotesTable;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/** Read-only view for staff who did not make the itinerary. */
class ViewQuote extends ViewRecord
{
    protected static string $resource = QuoteResource::class;

    public function getTitle(): string
    {
        return 'Quote '.$this->record->quote_no;
    }

    public function getSubheading(): ?string
    {
        return QuoteResource::canEdit($this->record) ? null
            : 'Made by '.($this->record->user?->name ?? 'another staff member').'. You can view it, download the PDF or make your own copy.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')->label('Preview & PDF')->icon(Heroicon::OutlinedDocumentArrowDown)
                ->url(fn () => route('quotes.print', $this->record))->openUrlInNewTab(),
            QuotesTable::duplicateAction(),
            EditAction::make(),
        ];
    }
}
