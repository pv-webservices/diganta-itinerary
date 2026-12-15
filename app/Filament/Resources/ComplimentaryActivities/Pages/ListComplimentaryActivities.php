<?php

namespace App\Filament\Resources\ComplimentaryActivities\Pages;

use App\Filament\Resources\ComplimentaryActivities\ComplimentaryActivityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListComplimentaryActivities extends ListRecords
{
    protected static string $resource = ComplimentaryActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
