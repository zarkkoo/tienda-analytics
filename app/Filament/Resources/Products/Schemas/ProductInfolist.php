<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Analytic;
use App\Models\Product;
use App\Support\AnalyticsReport;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Producto')->columns(3)->columnSpanFull()->schema([
                ImageEntry::make('image_url')->hiddenLabel()->imageHeight(160),
                TextEntry::make('name')->label('Nombre'),
                TextEntry::make('category.name')->label('Categoría')->badge(),
                TextEntry::make('brand')->label('Marca')->placeholder('—'),
                TextEntry::make('price')->label('Precio')->money('EUR'),
                TextEntry::make('stock')->numeric()->color(fn (int $state) => $state > 0 ? null : 'danger'),
                TextEntry::make('rating')->label('Valoración')->suffix(' ★'),
                IconEntry::make('is_active')->label('Visible')->boolean(),
                IconEntry::make('is_featured')->label('Destacado')->boolean(),
                TextEntry::make('description')->label('Descripción')->columnSpanFull(),
            ]),

            // Analíticas de todos los pasos del producto hasta la compra (histórico completo)
            Section::make('Embudo del producto (histórico completo)')
                ->description('Recorrido del producto desde que aparece en un listado hasta que se compra.')
                ->columns(6)
                ->columnSpanFull()
                ->schema(self::funnelEntries()),
        ]);
    }

    private static function funnelEntries(): array
    {
        $entries = [];
        $previousKey = null;

        foreach (Analytic::FUNNEL as $key => $label) {
            $prev = $previousKey;
            $entries[] = TextEntry::make('funnel_'.str_replace('.', '_', $key))
                ->label($label)
                ->state(fn (Product $record) => self::funnel($record)[$key])
                ->numeric()
                ->size('lg')
                ->weight('bold')
                ->helperText(fn (Product $record) => $prev
                    ? AnalyticsReport::rate(self::funnel($record)[$key], self::funnel($record)[$prev]).' % del paso anterior'
                    : null);
            $previousKey = $key;
        }

        return $entries;
    }

    private static function funnel(Product $product): array
    {
        static $cache = [];

        return $cache[$product->id] ??= (new AnalyticsReport(Carbon::create(2000), now()->endOfDay(), $product->id))->funnel();
    }
}
