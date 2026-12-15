<?php

namespace App\Filament\Resources\ComplimentaryActivities;

use App\Filament\Resources\ComplimentaryActivities\Pages\CreateComplimentaryActivity;
use App\Filament\Resources\ComplimentaryActivities\Pages\EditComplimentaryActivity;
use App\Filament\Resources\ComplimentaryActivities\Pages\ListComplimentaryActivities;
use App\Filament\Resources\Sights\SightResource;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class ComplimentaryActivityResource extends SightResource
{
    public const KIND = 'complimentary';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'Complimentary activity';

    protected static ?string $pluralModelLabel = 'Complimentary activities';

    public static function getPages(): array
    {
        return [
            'index' => ListComplimentaryActivities::route('/'),
            'create' => CreateComplimentaryActivity::route('/create'),
            'edit' => EditComplimentaryActivity::route('/{record}/edit'),
        ];
    }
}
