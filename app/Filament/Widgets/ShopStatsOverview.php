<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Widgets\Concerns\UsesAnalyticsFilters;
use App\Models\Analytic;
use App\Models\ExceptionLog;
use App\Models\Order;
use App\Models\User;
use App\Support\AnalyticsReport;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ShopStatsOverview extends StatsOverviewWidget
{
    use UsesAnalyticsFilters;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $r = $this->report();

        $orders = Order::whereBetween('created_at', [$r->start, $r->end])->where('status', '!=', OrderStatus::Cancelled);
        $revenue = (float) (clone $orders)->sum('total');
        $ordersCount = (clone $orders)->count();

        $sessions = $r->query()->whereNotNull('session_id')->distinct()->count('session_id');
        $buyingSessions = $r->query()->where('key', Analytic::ORDER_PLACED)->distinct()->count('session_id');

        $funnel = $r->funnel();
        $views = $funnel[Analytic::PRODUCT_VIEW];
        $purchases = $funnel[Analytic::PURCHASE];

        $errors = ExceptionLog::whereBetween('created_at', [$r->start, $r->end]);

        return [
            Stat::make('Ingresos', number_format($revenue, 2, ',', '.').' €')
                ->description($ordersCount.' pedidos · ticket medio '.number_format($ordersCount ? $revenue / $ordersCount : 0, 2, ',', '.').' €')
                ->descriptionIcon(Heroicon::Banknotes)
                ->chart(array_values($r->daily(Analytic::ORDER_PLACED)))
                ->color('success'),
            Stat::make('Conversión de sesiones', AnalyticsReport::rate($buyingSessions, $sessions).' %')
                ->description("{$buyingSessions} de {$sessions} sesiones compran")
                ->descriptionIcon(Heroicon::ArrowTrendingUp)
                ->color('primary'),
            Stat::make('Vista → compra', AnalyticsReport::rate($purchases, $views).' %')
                ->description("{$views} vistas de ficha · {$purchases} compras")
                ->descriptionIcon(Heroicon::Eye)
                ->chart(array_values($r->daily(Analytic::PRODUCT_VIEW)))
                ->color('info'),
            Stat::make('Nuevos usuarios', User::whereBetween('created_at', [$r->start, $r->end])->count())
                ->description(User::count().' usuarios en total')
                ->descriptionIcon(Heroicon::UserPlus),
            Stat::make('Abandono de carrito', AnalyticsReport::rate($funnel[Analytic::CART_ADD] - $funnel[Analytic::PURCHASE], $funnel[Analytic::CART_ADD]).' %')
                ->description($funnel[Analytic::CART_ADD].' añadidos al carrito')
                ->descriptionIcon(Heroicon::ShoppingCart)
                ->color('warning'),
            Stat::make('Errores registrados', (clone $errors)->count())
                ->description((clone $errors)->where('resolved', false)->count().' sin resolver')
                ->descriptionIcon(Heroicon::ExclamationTriangle)
                ->color((clone $errors)->where('resolved', false)->exists() ? 'danger' : 'gray'),
        ];
    }
}
