<?php

namespace App\Filament\Resources\Quotes;

use App\Filament\Resources\Quotes\Pages\CreateQuote;
use App\Filament\Resources\Quotes\Pages\EditQuote;
use App\Filament\Resources\Quotes\Pages\ListQuotes;
use App\Filament\Resources\Quotes\Pages\ViewQuote;
use App\Filament\Resources\Quotes\Schemas\QuoteForm;
use App\Filament\Resources\Quotes\Tables\QuotesTable;
use App\Models\Quote;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class QuoteResource extends Resource
{
    protected static ?string $model = Quote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 0;

    protected static ?string $modelLabel = 'Itinerary';

    protected static ?string $pluralModelLabel = 'Itineraries';

    protected static ?string $recordTitleAttribute = 'client_name';

    /** Only the staff member who made an itinerary (or an admin) can change it; everyone can view it. */
    public static function ownsOrAdmin(Model $record): bool
    {
        $user = auth()->user();

        return $user && ($user->is_admin || (int) $record->user_id === (int) $user->id);
    }

    public static function canEdit(Model $record): bool
    {
        return static::ownsOrAdmin($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::ownsOrAdmin($record);
    }

    public static function canView(Model $record): bool
    {
        return auth()->check();
    }

    public static function form(Schema $schema): Schema
    {
        return QuoteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QuotesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuotes::route('/'),
            'create' => CreateQuote::route('/create'),
            'view' => ViewQuote::route('/{record}'),
            'edit' => EditQuote::route('/{record}/edit'),
        ];
    }
}
