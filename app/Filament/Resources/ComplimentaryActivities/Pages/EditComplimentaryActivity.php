<?php

namespace App\Filament\Resources\ComplimentaryActivities\Pages;

use App\Filament\Resources\ComplimentaryActivities\ComplimentaryActivityResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditComplimentaryActivity extends EditRecord
{
    protected static string $resource = ComplimentaryActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('unmark')->label('Remove from complimentary')->color('danger')->requiresConfirmation()
                ->modalDescription('It stays in the Activities list and is no longer printed on the Complimentary activities page.')
                ->action(function () {
                    $this->record->update(['is_complimentary' => false]);
                    $this->redirect(ComplimentaryActivityResource::getUrl('index'));
                }),
        ];
    }
}
