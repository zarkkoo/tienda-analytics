<?php

namespace App\Filament\Pages;

use App\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Analíticas de la tienda';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    DatePicker::make('startDate')
                        ->label('Desde')
                        ->default(now()->subDays(29))
                        ->maxDate(fn ($get) => $get('endDate') ?: now()),
                    DatePicker::make('endDate')
                        ->label('Hasta')
                        ->default(now())
                        ->minDate(fn ($get) => $get('startDate'))
                        ->maxDate(now()),
                    Select::make('product')
                        ->label('Producto (embudo)')
                        ->placeholder('Todos los productos')
                        ->options(fn () => Product::orderBy('name')->pluck('name', 'id'))
                        ->searchable(),
                ]),
        ]);
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
