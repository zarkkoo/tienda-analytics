<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Productos del pedido';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('product_name')
            ->columns([
                TextColumn::make('product_name')->label('Producto')
                    ->url(fn ($record) => $record->product_id ? ProductResource::getUrl('view', ['record' => $record->product_id]) : null),
                TextColumn::make('unit_price')->label('Precio')->money('EUR'),
                TextColumn::make('quantity')->label('Cantidad')->numeric(),
                TextColumn::make('subtotal')->money('EUR')->summarize(\Filament\Tables\Columns\Summarizers\Sum::make()->money('EUR')->label('Total')),
            ])
            ->paginated(false);
    }
}
