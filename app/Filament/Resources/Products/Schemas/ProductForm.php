<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Producto')->columns(2)->columnSpan(2)->schema([
                TextInput::make('name')->label('Nombre')->required()->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, $set, $operation) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(255),
                Select::make('category_id')->label('Categoría')->relationship('category', 'name')->searchable()->preload()->required()
                    ->createOptionForm([TextInput::make('name')->label('Nombre')->required()]),
                TextInput::make('brand')->label('Marca')->maxLength(255),
                Textarea::make('description')->label('Descripción')->rows(5)->columnSpanFull(),
                TextInput::make('image_url')->label('Imagen (URL o ruta /images/...)')->columnSpanFull(),
                TextInput::make('image_credit')->label('Crédito de la foto'),
                TextInput::make('image_source_url')->label('Fuente de la foto')->url(),
            ]),
            Section::make('Venta')->columnSpan(1)->schema([
                TextInput::make('price')->label('Precio')->required()->numeric()->minValue(0)->step(0.01)->suffix('€'),
                TextInput::make('stock')->required()->integer()->minValue(0)->default(0),
                TextInput::make('rating')->label('Valoración')->numeric()->minValue(0)->maxValue(5)->step(0.1)->default(0),
                Toggle::make('is_active')->label('Visible en la tienda')->default(true),
                Toggle::make('is_featured')->label('Destacado'),
            ]),
        ])->columns(3);
    }
}
