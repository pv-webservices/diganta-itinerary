<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name'),
            TextColumn::make('phone'),
            TextColumn::make('email')->label('Login email'),
            TextColumn::make('code')->label('Initials')->state(fn ($record) => $record->initials()),
            IconColumn::make('is_admin')->boolean()->label('Admin'),
        ])->recordActions([EditAction::make()]);
    }
}
