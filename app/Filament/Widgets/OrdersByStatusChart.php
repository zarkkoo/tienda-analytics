<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Widgets\Concerns\UsesAnalyticsFilters;
use App\Models\Order;
use Filament\Widgets\ChartWidget;

class OrdersByStatusChart extends ChartWidget
{
    use UsesAnalyticsFilters;

    protected static ?int $sort = 4;

    protected ?string $heading = 'Pedidos por estado de envío';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $r = $this->report();
        $counts = Order::whereBetween('created_at', [$r->start, $r->end])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $colors = [
            'pending' => '#9ca3af', 'paid' => '#38bdf8', 'processing' => '#f59e0b',
            'shipped' => '#6366f1', 'delivered' => '#10b981', 'cancelled' => '#f43f5e',
        ];

        return [
            'datasets' => [[
                'data' => array_map(fn (OrderStatus $s) => (int) ($counts[$s->value] ?? 0), OrderStatus::cases()),
                'backgroundColor' => array_values($colors),
            ]],
            'labels' => array_map(fn (OrderStatus $s) => $s->getLabel(), OrderStatus::cases()),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'right']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
