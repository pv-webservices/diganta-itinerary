<?php

namespace App\Filament\Resources\ContentItems\Schemas;

use App\Models\ContentItem;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ContentItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->options(ContentItem::TYPES)->required()->live(),
            Select::make('condition')->label('Show')->options(ContentItem::CONDITIONS)->default('always')->required(),
            Textarea::make('text')->label(fn ($get) => $get('type') === 'faq' ? 'Question' : 'Text')->required()->rows(2)
                ->helperText('For "Included", the text {meals} is replaced by the meal line, e.g. "6 breakfasts and 6 dinners".')
                ->columnSpanFull(),
            Textarea::make('detail')->label(fn ($get) => $get('type') === 'faq' ? 'Answer' : 'How / note')->rows(2)
                ->visible(fn ($get) => in_array($get('type'), ['faq', 'pay_locally']))->columnSpanFull(),
            TextInput::make('sort')->numeric()->default(10)
                ->helperText('Included lines: below 100 print before the day-specific tickets, 100 and above after them.'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }
}
