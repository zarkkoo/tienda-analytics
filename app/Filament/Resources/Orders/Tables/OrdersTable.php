<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user')->withCount('items'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('Pedido')->searchable()->weight('medium'),
                TextColumn::make('user.name')->label('Cliente')->searchable()->placeholder('Cuenta eliminada'),
                TextColumn::make('items_count')->label('Artículos')->numeric(),
                TextColumn::make('total')->money('EUR')->sortable(),
                TextColumn::make('status')->label('Estado')->badge()->sortable(),
                TextColumn::make('shipping_city')->label('Ciudad')->toggleable(),
                TextColumn::make('tracking_number')->label('Seguimiento')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(OrderStatus::class)->multiple(),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label('Desde'),
                        DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([
                Action::make('changeStatus')
                    ->label('Estado')
                    ->icon(Heroicon::OutlinedTruck)
                    ->fillForm(fn (Order $record) => ['status' => $record->status, 'tracking_number' => $record->tracking_number])
                    ->schema([
                        Select::make('status')->label('Nuevo estado')->options(OrderStatus::class)->required()->native(false),
                        TextInput::make('tracking_number')->label('Nº de seguimiento'),
                    ])
                    ->action(function (Order $record, array $data) {
                        $record->update($data);
                        Notification::make()->title('Estado actualizado')->success()->send();
                    }),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markShipped')
                        ->label('Marcar como enviados')
                        ->icon(Heroicon::OutlinedTruck)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => OrderStatus::Shipped])),
                    BulkAction::make('markDelivered')
                        ->label('Marcar como entregados')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => OrderStatus::Delivered])),
                ]),
            ]);
    }
}
