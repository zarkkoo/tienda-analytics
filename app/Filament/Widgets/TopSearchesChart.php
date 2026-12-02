<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\UsesAnalyticsFilters;
use App\Models\Analytic;
use Filament\Widgets\ChartWidget;

class TopSearchesChart extends ChartWidget
{
    use UsesAnalyticsFilters;

    protected static ?int $sort = 5;

    protected ?string $heading = 'Búsquedas más frecuentes';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $r = $this->report();
        $terms = Analytic::query()
            ->where('key', Analytic::SEARCH)
            ->whereBetween('created_at', [$r->start, $r->end])
            ->pluck('meta')
            ->map(fn ($meta) => mb_strtolower(trim($meta['term'] ?? '')))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(10);

        return [
            'datasets' => [[
                'label' => 'Búsquedas',
                'data' => $terms->values()->all(),
                'backgroundColor' => '#f59e0b',
            ]],
            'labels' => $terms->keys()->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
