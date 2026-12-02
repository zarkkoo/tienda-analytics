<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Estado del envío')->columns(2)->schema([
                Select::make('status')->label('Estado')->options(OrderStatus::class)->required()->native(false),
                TextInput::make('tracking_number')->label('Nº de seguimiento'),
                DateTimePicker::make('shipped_at')->label('Enviado'),
                DateTimePicker::make('delivered_at')->label('Entregado'),
            ]),
            Section::make('Dirección de envío')->columns(2)->schema([
                TextInput::make('shipping_name')->label('Nombre')->required(),
                TextInput::make('shipping_phone')->label('Teléfono'),
                TextInput::make('shipping_address')->label('Dirección')->required()->columnSpanFull(),
                TextInput::make('shipping_city')->label('Ciudad')->required(),
                TextInput::make('shipping_postal_code')->label('Código postal')->required(),
            ]),
        ]);
    }
}
