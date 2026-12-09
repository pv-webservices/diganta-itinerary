<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CompanySettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $title = 'Company details';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.company-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        $this->form->fill(Setting::get('company', []));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Printed on every itinerary')->columns(2)->schema([
                TextInput::make('name')->required(),
                TextInput::make('since')->label('Operating since'),
                TextInput::make('phone')->label('Main phone'),
                TextInput::make('email')->email(),
                TextInput::make('web')->label('Website (as shown)'),
                TextInput::make('web_url')->label('Website link')->url(),
                TextInput::make('address')->columnSpanFull(),
                TextInput::make('tagline'),
                TextInput::make('certified_by'),
            ]),
            Section::make('Reviews and links (QR codes)')->columns(2)->schema([
                TextInput::make('reviews_rating')->label('Google rating'),
                TextInput::make('reviews_count')->label('Number of Google reviews'),
                TextInput::make('reviews_url')->label('Google reviews link')->url()->columnSpanFull(),
                TextInput::make('whatsapp_url')->label('WhatsApp link')->url(),
                TextInput::make('terms_url')->label('Full terms & conditions link')->url(),
                TextInput::make('instagram')->label('Instagram handle'),
                TextInput::make('instagram_url')->label('Instagram link')->url(),
            ]),
            Section::make('Team (first = Tour Manager, second = Sales / payments)')->schema([
                Repeater::make('team')->hiddenLabel()->schema([
                    TextInput::make('name')->required(),
                    TextInput::make('role'),
                    TextInput::make('phone'),
                ])->columns(3)->reorderable()->maxItems(4),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')->label('Save')->action(function () {
                $data = $this->form->getState();
                $data['phone_tel'] = preg_replace('/[^0-9+]/', '', (string) ($data['phone'] ?? ''));
                Setting::put('company', $data);
                Notification::make()->title('Saved')->success()->send();
            }),
        ];
    }
}
