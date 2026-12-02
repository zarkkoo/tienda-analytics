<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Widgets\Concerns\UsesAnalyticsFilters;
use App\Models\Analytic;
use App\Models\Category;
use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Embudo por producto: cuántas veces pasa cada producto por cada paso hasta comprarse. */
class ProductFunnelTable extends TableWidget
{
    use UsesAnalyticsFilters;

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Embudo por producto';

    public function table(Table $table): Table
    {
        $r = $this->report();
        $range = fn (Builder $query) => $query->whereBetween('created_at', [$r->start, $r->end]);

        $counts = [];
        foreach (Analytic::FUNNEL as $key => $label) {
            $alias = str_replace('.', '_', $key);
            $counts["analytics as {$alias}"] = fn (Builder $q) => $range($q)->where('key', $key);
        }

        return $table
            ->query(fn () => Product::query()
                ->with('category')
                ->withCount($counts)
                ->withSum(['analytics as revenue' => fn (Builder $q) => $range($q)->where('key', Analytic::PURCHASE)], 'value'))
            ->defaultSort('product_view', 'desc')
            ->columns([
                TextColumn::make('name')->label('Producto')->searchable()->limit(35)
                    ->description(fn (Product $record) => $record->category->name),
                TextColumn::make('product_impression')->label('Impresiones')->numeric()->sortable(),
                TextColumn::make('product_click')->label('Clics')->numeric()->sortable()
                    ->description(fn (Product $record) => self::pct($record->product_click, $record->product_impression).' CTR'),
                TextColumn::make('product_view')->label('Vistas')->numeric()->sortable(),
                TextColumn::make('cart_add')->label('Carrito')->numeric()->sortable()
                    ->description(fn (Product $record) => self::pct($record->cart_add, $record->product_view).' de vistas'),
                TextColumn::make('checkout_start')->label('Checkout')->numeric()->sortable(),
                TextColumn::make('product_purchase')->label('Compras')->numeric()->sortable()
                    ->description(fn (Product $record) => self::pct($record->product_purchase, $record->product_view).' de vistas')
                    ->color('success')->weight('bold'),
                TextColumn::make('revenue')->label('Ingresos')->money('EUR')->sortable(),
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Categoría')->options(fn () => Category::pluck('name', 'id')),
            ])
            ->recordUrl(fn (Product $record) => ProductResource::getUrl('view', ['record' => $record]))
            ->paginated([10, 25, 50]);
    }

    private static function pct(int|float|null $part, int|float|null $total): string
    {
        return ($total ? round(($part ?? 0) / $total * 100, 1) : 0).' %';
    }
}
