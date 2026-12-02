<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_url')->label('')->imageSize(40)->square(),
                TextColumn::make('name')->label('Nombre')->searchable()->sortable()
                    ->description(fn ($record) => $record->brand),
                TextColumn::make('category.name')->label('Categoría')->badge()->sortable(),
                TextColumn::make('price')->label('Precio')->money('EUR')->sortable(),
                TextColumn::make('stock')->numeric()->sortable()
                    ->color(fn (int $state) => $state === 0 ? 'danger' : ($state <= 5 ? 'warning' : null)),
                TextColumn::make('rating')->label('★')->sortable(),
                ToggleColumn::make('is_active')->label('Visible'),
                IconColumn::make('is_featured')->label('Destacado')->boolean()->toggleable(),
                TextColumn::make('created_at')->label('Creado')->dateTime('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')->label('Categoría')->relationship('category', 'name'),
                SelectFilter::make('brand')->label('Marca')->options(fn () => Product::whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand', 'brand')),
                TernaryFilter::make('is_active')->label('Visible'),
                TernaryFilter::make('is_featured')->label('Destacado'),
                Filter::make('out_of_stock')->label('Sin stock')->query(fn (Builder $query) => $query->where('stock', 0)),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
