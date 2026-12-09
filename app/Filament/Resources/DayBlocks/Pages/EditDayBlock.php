<?php

namespace App\Filament\Resources\DayBlocks\Pages;

use App\Filament\Resources\DayBlocks\DayBlockResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDayBlock extends EditRecord
{
    protected static string $resource = DayBlockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
