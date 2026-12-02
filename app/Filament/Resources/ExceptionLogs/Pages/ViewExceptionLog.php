<?php

namespace App\Filament\Resources\ExceptionLogs\Pages;

use App\Filament\Resources\ExceptionLogs\ExceptionLogResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewExceptionLog extends ViewRecord
{
    protected static string $resource = ExceptionLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('toggleResolved')
                ->label(fn () => $this->record->resolved ? 'Reabrir' : 'Marcar como resuelto')
                ->icon(Heroicon::OutlinedCheck)
                ->color(fn () => $this->record->resolved ? 'gray' : 'success')
                ->action(fn () => $this->record->update(['resolved' => ! $this->record->resolved])),
            DeleteAction::make(),
        ];
    }
}
