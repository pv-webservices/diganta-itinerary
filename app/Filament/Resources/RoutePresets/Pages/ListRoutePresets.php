<?php

namespace App\Filament\Resources\RoutePresets\Pages;

use App\Filament\Resources\RoutePresets\RoutePresetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRoutePresets extends ListRecords
{
    protected static string $resource = RoutePresetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
