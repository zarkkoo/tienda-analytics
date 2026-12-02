<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAnalyticsFilters;
use App\Models\Analytic;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class EventsOverTimeChart extends ChartWidget
{
    use UsesAnalyticsFilters;

    protected static ?int $sort = 3;

    protected ?string $heading = 'Evolución diaria';

    protected ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $r = $this->report();
        $series = [
            [Analytic::PRODUCT_VIEW, 'Vistas de ficha', '#818cf8'],
            [Analytic::CART_ADD, 'Añadidos al carrito', '#f59e0b'],
            [Analytic::PURCHASE, 'Productos comprados', '#10b981'],
        ];

        $datasets = [];
        $labels = [];
        foreach ($series as [$key, $label, $color]) {
            $daily = $r->daily($key);
            $labels = array_map(fn ($d) => Carbon::parse($d)->format('d/m'), array_keys($daily));
            $datasets[] = [
                'label' => $label,
                'data' => array_values($daily),
                'borderColor' => $color,
                'backgroundColor' => $color.'33',
                'tension' => 0.3,
                'fill' => false,
            ];
        }

        return ['datasets' => $datasets, 'labels' => $labels];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
