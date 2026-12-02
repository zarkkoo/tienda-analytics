<?php

namespace App\Filament\Widgets\Concerns;

use App\Support\AnalyticsReport;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

trait UsesAnalyticsFilters
{
    use InteractsWithPageFilters;

    protected function report(): AnalyticsReport
    {
        return AnalyticsReport::fromFilters($this->pageFilters);
    }
}
