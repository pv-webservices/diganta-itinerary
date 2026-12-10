<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Full name (printed on itineraries)')->required()
                ->placeholder('e.g. Mr. Yogesh Kumar')->live(onBlur: true),
            TextInput::make('phone')->label('Mobile (printed on itineraries)')->tel()->required()
                ->placeholder('+91 98765 43210'),
            TextInput::make('email')->label('Login email')->email()->required()->unique(ignoreRecord: true),
            TextInput::make('password')->password()->revealable()->minLength(8)
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'create'
                    ? 'At least 8 characters. Share it with the staff member.'
                    : 'Leave empty to keep the current password.'),
            TextInput::make('code')->label('Initials in quote numbers')->maxLength(4)->alpha()
                ->placeholder(fn (Get $get) => User::initialsFor((string) $get('name')))
                ->helperText(fn (Get $get) => 'Leave empty to use '.User::initialsFor((string) $get('name'))
                    .' (from the name), e.g. DTPL-'.User::initialsFor((string) $get('name')).now()->format('y').'-50001.')
                ->dehydrateStateUsing(fn ($state) => filled($state) ? strtoupper($state) : null),
            Toggle::make('is_admin')->label('Admin (can edit the content library, images and staff users)'),
        ]);
    }
}
