<?php

namespace App\Support;

use App\Models\Analytic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Consultas de analítica reutilizadas por el dashboard y las fichas de producto.
 */
class AnalyticsReport
{
    public function __construct(
        public Carbon $start,
        public Carbon $end,
        public ?int $productId = null,
    ) {}

    public static function fromFilters(?array $filters): self
    {
        $start = filled($filters['startDate'] ?? null) ? Carbon::parse($filters['startDate']) : now()->subDays(29);
        $end = filled($filters['endDate'] ?? null) ? Carbon::parse($filters['endDate']) : now();

        return new self($start->startOfDay(), $end->endOfDay(), filled($filters['product'] ?? null) ? (int) $filters['product'] : null);
    }

    public function query(): Builder
    {
        return Analytic::query()
            ->whereBetween('created_at', [$this->start, $this->end])
            ->when($this->productId, fn (Builder $q) => $q->where('product_id', $this->productId));
    }

    /** Conteo de cada paso del embudo: [key => total]. */
    public function funnel(): array
    {
        $counts = $this->query()
            ->whereIn('key', array_keys(Analytic::FUNNEL))
            ->selectRaw('`key`, COUNT(*) as total')
            ->groupBy('key')
            ->pluck('total', 'key');

        return collect(Analytic::FUNNEL)->mapWithKeys(fn ($label, $key) => [$key => (int) ($counts[$key] ?? 0)])->all();
    }

    /** Serie diaria de un evento: [Y-m-d => total]. */
    public function daily(string $key): array
    {
        $rows = $this->query()->where('key', $key)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $series = [];
        for ($d = $this->start->copy(); $d->lte($this->end); $d->addDay()) {
            $series[$d->toDateString()] = (int) ($rows[$d->toDateString()] ?? 0);
        }

        return $series;
    }

    public static function rate(int|float $part, int|float $total): float
    {
        return $total > 0 ? round($part / $total * 100, 1) : 0.0;
    }
}
