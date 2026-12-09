<?php

namespace App\Filament\Resources\Quotes\Pages;

use App\Filament\Resources\Quotes\QuoteResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditQuote extends EditRecord
{
    protected static string $resource = QuoteResource::class;

    public function getTitle(): string
    {
        return 'Quote '.$this->record->quote_no;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')->label('Preview & PDF')->icon(Heroicon::OutlinedDocumentArrowDown)
                ->url(fn () => route('quotes.print', $this->record))->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
