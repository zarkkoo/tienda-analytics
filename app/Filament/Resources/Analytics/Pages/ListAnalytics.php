<?php

namespace App\Filament\Resources\Analytics\Pages;

use App\Filament\Resources\Analytics\AnalyticResource;
use App\Models\Analytic;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAnalytics extends ListRecords
{
    protected static string $resource = AnalyticResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Todos'),
            'funnel' => Tab::make('Embudo de producto')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('key', array_keys(Analytic::FUNNEL))),
            'cart' => Tab::make('Carrito')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('key', 'like', 'cart.%')),
            'orders' => Tab::make('Pedidos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('key', 'like', 'order.%')),
            'catalog' => Tab::make('Búsquedas y filtros')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('key', 'like', 'catalog.%')),
            'users' => Tab::make('Usuarios')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('key', 'like', 'user.%')),
        ];
    }
}
