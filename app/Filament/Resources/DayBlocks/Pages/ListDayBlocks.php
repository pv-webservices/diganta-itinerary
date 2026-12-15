<?php

namespace App\Filament\Resources\DayBlocks\Pages;

use App\Filament\Resources\DayBlocks\DayBlockResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDayBlocks extends ListRecords
{
    protected static string $resource = DayBlockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
