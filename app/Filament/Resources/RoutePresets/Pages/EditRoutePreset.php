<?php

namespace App\Filament\Resources\RoutePresets\Pages;

use App\Filament\Resources\RoutePresets\RoutePresetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRoutePreset extends EditRecord
{
    protected static string $resource = RoutePresetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
