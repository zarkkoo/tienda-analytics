<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ExceptionLogs\ExceptionLogResource;
use App\Models\ExceptionLog;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestExceptions extends TableWidget
{
    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Últimos errores';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ExceptionLog::query()->latest()->limit(5))
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->since(),
                TextColumn::make('type')->label('Tipo')->formatStateUsing(fn ($state) => class_basename($state)),
                TextColumn::make('message')->label('Mensaje')->limit(70),
                TextColumn::make('url')->label('URL')->limit(40),
                IconColumn::make('resolved')->label('Resuelto')->boolean(),
            ])
            ->recordUrl(fn (ExceptionLog $record) => ExceptionLogResource::getUrl('view', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Sin errores registrados');
    }
}
