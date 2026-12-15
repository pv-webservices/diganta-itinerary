<?php

namespace App\Filament\Resources\Quotes\Pages;

use App\Filament\Resources\Quotes\QuoteResource;
use App\Filament\Resources\Quotes\Schemas\QuoteForm;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;

class EditQuote extends EditRecord
{
    protected static string $resource = QuoteResource::class;

    public function getTitle(): string
    {
        return 'Quote '.$this->record->quote_no;
    }

    /** Saves the form, then opens the itinerary preview (so it always shows the latest changes). */
    protected function previewAction(string $name): Action
    {
        return Action::make($name)->label('Preview & PDF')->icon(Heroicon::OutlinedDocumentArrowDown)->color('gray')
            ->action(function () {
                $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                $this->js('window.open('.Js::from(route('quotes.print', $this->record)).', "_blank")');
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveTop')->label('Save')->icon(Heroicon::OutlinedCheck)->keyBindings(['mod+s'])
                ->action(fn () => $this->save(shouldRedirect: false)),
            $this->previewAction('pdf'),
            DeleteAction::make(),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction()->keyBindings([]),
            $this->previewAction('pdfBottom'),
            $this->getCancelFormAction(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return QuoteForm::normalize($data);
    }
}
