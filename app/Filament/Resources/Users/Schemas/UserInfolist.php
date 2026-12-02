<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Analytic;
use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cuenta')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('name')->label('Nombre'),
                TextEntry::make('email'),
                IconEntry::make('is_admin')->label('Admin')->boolean(),
                TextEntry::make('phone')->label('Teléfono')->placeholder('—'),
                TextEntry::make('address')->label('Dirección')->placeholder('—'),
                TextEntry::make('city')->label('Ciudad')->placeholder('—'),
                TextEntry::make('created_at')->label('Registrado')->dateTime('d/m/Y H:i'),
            ]),
            Section::make('Actividad')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('orders_total')->label('Pedidos')->state(fn (User $record) => $record->orders()->count()),
                TextEntry::make('spent_total')->label('Gastado')->money('EUR')->state(fn (User $record) => $record->orders()->where('status', '!=', 'cancelled')->sum('total')),
                TextEntry::make('views_total')->label('Productos vistos')->state(fn (User $record) => $record->analytics()->where('key', Analytic::PRODUCT_VIEW)->count()),
                TextEntry::make('last_seen')->label('Última actividad')->state(fn (User $record) => $record->analytics()->max('created_at'))->since()->placeholder('—'),
            ]),
        ]);
    }
}
