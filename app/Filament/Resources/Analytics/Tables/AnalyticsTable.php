<?php

namespace App\Filament\Resources\Analytics\Tables;

use App\Models\Analytic;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AnalyticsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'product', 'order']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('key')->label('Key')->badge()->searchable()
                    ->color(fn (string $state) => match (true) {
                        str_starts_with($state, 'product.purchase'), $state === 'order.placed' => 'success',
                        str_starts_with($state, 'cart.'), str_starts_with($state, 'checkout.') => 'warning',
                        str_starts_with($state, 'product.') => 'info',
                        str_starts_with($state, 'user.') => 'gray',
                        default => 'primary',
                    }),
                TextColumn::make('product.name')->label('Producto')->placeholder('—')->limit(30)->searchable(),
                TextColumn::make('user.name')->label('Usuario')->placeholder('Invitado')->searchable(),
                TextColumn::make('order.number')->label('Pedido')->placeholder('—')->toggleable(),
                TextColumn::make('value')->label('Valor')->money('EUR')->placeholder('—')->sortable(),
                TextColumn::make('meta')->label('Meta')
                    ->formatStateUsing(fn ($state, $record) => collect($record->meta ?? [])->map(fn ($v, $k) => $k.': '.(is_array($v) ? implode(',', $v) : $v))->implode(' · '))
                    ->limit(60)->toggleable(),
                TextColumn::make('session_id')->label('Sesión')->limit(8)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('key')->label('Key')->options(Analytic::keys())->multiple(),
                SelectFilter::make('product')->label('Producto')->relationship('product', 'name')->searchable()->preload(),
                SelectFilter::make('user')->label('Usuario')->relationship('user', 'name')->searchable(),
                TernaryFilter::make('user_id')->label('Tipo de visitante')->nullable()
                    ->trueLabel('Registrados')->falseLabel('Invitados'),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label('Desde'),
                        DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()])
            ->paginated([25, 50, 100]);
    }
}
