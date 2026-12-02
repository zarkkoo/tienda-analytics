<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cuenta')->columns(2)->schema([
                TextInput::make('name')->label('Nombre')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('password')->label('Contraseña')->password()->revealable()
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Déjalo vacío para no cambiarla.' : null),
                Toggle::make('is_admin')->label('Administrador (acceso al panel)')->inline(false),
            ]),
            Section::make('Datos de envío')->columns(2)->schema([
                TextInput::make('phone')->label('Teléfono')->tel(),
                TextInput::make('address')->label('Dirección'),
                TextInput::make('city')->label('Ciudad'),
                TextInput::make('postal_code')->label('Código postal'),
            ]),
        ]);
    }
}
