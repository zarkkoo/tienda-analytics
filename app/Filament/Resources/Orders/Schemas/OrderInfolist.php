<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pedido')->columns(3)->schema([
                TextEntry::make('number')->label('Número')->copyable()->weight('bold'),
                TextEntry::make('status')->label('Estado')->badge(),
                TextEntry::make('total')->money('EUR')->weight('bold'),
                TextEntry::make('user.name')->label('Cliente')->placeholder('Cuenta eliminada'),
                TextEntry::make('user.email')->label('Email')->placeholder('—'),
                TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
            ]),
            Section::make('Envío')->columns(3)->schema([
                TextEntry::make('shipping_name')->label('Destinatario'),
                TextEntry::make('shipping_address')->label('Dirección')
                    ->formatStateUsing(fn ($record) => "{$record->shipping_address}, {$record->shipping_postal_code} {$record->shipping_city}"),
                TextEntry::make('shipping_phone')->label('Teléfono')->placeholder('—'),
                TextEntry::make('tracking_number')->label('Seguimiento')->placeholder('—')->copyable(),
                TextEntry::make('shipped_at')->label('Enviado')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextEntry::make('delivered_at')->label('Entregado')->dateTime('d/m/Y H:i')->placeholder('—'),
            ]),
        ]);
    }
}
