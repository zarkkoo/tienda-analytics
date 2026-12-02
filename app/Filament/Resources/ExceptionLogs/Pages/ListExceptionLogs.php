<?php

namespace App\Filament\Resources\ExceptionLogs\Pages;

use App\Filament\Resources\ExceptionLogs\ExceptionLogResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class ListExceptionLogs extends ListRecords
{
    protected static string $resource = ExceptionLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testError')
                ->label('Generar error de prueba')
                ->icon(Heroicon::OutlinedBeaker)
                ->color('gray')
                ->action(function () {
                    // report() pasa por el manejador de excepciones → se guarda en exception_logs
                    report(new RuntimeException('Error de prueba generado desde el panel de administración.'));
                    Notification::make()->title('Error de prueba registrado')->success()->send();
                }),
        ];
    }
}
