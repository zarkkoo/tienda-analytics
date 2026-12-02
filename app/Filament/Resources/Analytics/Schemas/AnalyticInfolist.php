<?php

namespace App\Filament\Resources\Analytics\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AnalyticInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Evento')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('key')->label('Key')->badge(),
                TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i:s'),
                TextEntry::make('value')->label('Valor')->money('EUR')->placeholder('—'),
                TextEntry::make('user.name')->label('Usuario')->placeholder('Invitado'),
                TextEntry::make('product.name')->label('Producto')->placeholder('—'),
                TextEntry::make('order.number')->label('Pedido')->placeholder('—'),
                TextEntry::make('session_id')->label('Sesión')->placeholder('—')->limit(16)->copyable(),
                TextEntry::make('ip')->label('IP')->placeholder('—'),
                TextEntry::make('user_agent')->label('Navegador')->placeholder('—')->limit(60),
                TextEntry::make('url')->label('URL')->placeholder('—')->columnSpanFull(),
                TextEntry::make('referrer')->label('Referrer')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Datos adicionales')->columnSpanFull()->schema([
                KeyValueEntry::make('meta')->hiddenLabel()
                    ->state(fn ($record) => collect($record->meta ?? [])->map(fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v)->all()),
            ]),
        ]);
    }
}
