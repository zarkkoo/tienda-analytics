<?php

namespace App\Filament\Resources\ExceptionLogs\Tables;

use App\Models\ExceptionLog;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class ExceptionLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('type')->label('Tipo')->formatStateUsing(fn ($state) => class_basename($state))
                    ->tooltip(fn ($record) => $record->type)->badge()->color('danger')->searchable(),
                TextColumn::make('message')->label('Mensaje')->limit(60)->searchable()->wrap(),
                TextColumn::make('url')->label('URL')->limit(40)->toggleable(),
                TextColumn::make('user.name')->label('Usuario')->placeholder('—')->toggleable(),
                IconColumn::make('resolved')->label('Resuelto')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('resolved')->label('Resuelto'),
                SelectFilter::make('type')->label('Tipo')
                    ->options(fn () => ExceptionLog::distinct()->pluck('type', 'type')->map(fn ($t) => class_basename($t))),
            ])
            ->recordActions([
                Action::make('toggleResolved')
                    ->label(fn (ExceptionLog $record) => $record->resolved ? 'Reabrir' : 'Resolver')
                    ->icon(fn (ExceptionLog $record) => $record->resolved ? Heroicon::OutlinedArrowPath : Heroicon::OutlinedCheck)
                    ->color(fn (ExceptionLog $record) => $record->resolved ? 'gray' : 'success')
                    ->action(fn (ExceptionLog $record) => $record->update(['resolved' => ! $record->resolved])),
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('resolve')->label('Marcar como resueltos')->icon(Heroicon::OutlinedCheck)
                        ->action(fn (Collection $records) => $records->each->update(['resolved' => true])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
