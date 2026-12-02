<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('orders')->withSum(['orders as spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'total'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('city')->label('Ciudad')->toggleable(),
                TextColumn::make('orders_count')->label('Pedidos')->numeric()->sortable(),
                TextColumn::make('spent')->label('Gastado')->money('EUR')->sortable(),
                IconColumn::make('is_admin')->label('Admin')->boolean(),
                TextColumn::make('created_at')->label('Registro')->dateTime('d/m/Y')->sortable(),
            ])
            ->filters([TernaryFilter::make('is_admin')->label('Administrador')])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
