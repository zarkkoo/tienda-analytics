<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAnalyticsFilters;
use App\Models\Analytic;
use App\Models\Product;
use App\Support\AnalyticsReport;
use Filament\Widgets\ChartWidget;

/** Embudo: impresión → clic → vista → carrito → checkout → compra. */
class ProductFunnelChart extends ChartWidget
{
    use UsesAnalyticsFilters;

    protected static ?int $sort = 2;

    protected ?string $maxHeight = '300px';

    public function getHeading(): string
    {
        $product = $this->report()->productId ? Product::find($this->report()->productId) : null;

        return 'Embudo de compra'.($product ? ' · '.$product->name : ' · todos los productos');
    }

    public function getDescription(): ?string
    {
        $f = $this->report()->funnel();
        $first = reset($f);

        return 'Conversión global impresión → compra: '.AnalyticsReport::rate(end($f), $first).' %';
    }

    protected function getData(): array
    {
        $funnel = $this->report()->funnel();
        $values = array_values($funnel);
        $labels = [];

        foreach (array_values(Analytic::FUNNEL) as $i => $label) {
            $labels[] = $i === 0 ? $label : $label.' ('.AnalyticsReport::rate($values[$i], $values[$i - 1]).' %)';
        }

        return [
            'datasets' => [[
                'label' => 'Eventos',
                'data' => $values,
                'backgroundColor' => ['#94a3b8', '#60a5fa', '#818cf8', '#f59e0b', '#fb923c', '#10b981'],
                'borderWidth' => 0,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['type' => 'logarithmic']],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
