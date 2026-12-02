<?php

namespace App\Filament\Resources\ExceptionLogs\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ExceptionLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Error')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('type')->label('Tipo')->badge()->color('danger')->columnSpan(2),
                IconEntry::make('resolved')->label('Resuelto')->boolean(),
                TextEntry::make('message')->label('Mensaje')->columnSpanFull(),
                TextEntry::make('file')->label('Archivo')->formatStateUsing(fn ($record) => $record->file.':'.$record->line)->columnSpan(2),
                TextEntry::make('code')->label('Código')->placeholder('—'),
                TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i:s'),
                TextEntry::make('user.name')->label('Usuario')->placeholder('Invitado'),
                TextEntry::make('ip')->label('IP')->placeholder('—'),
                TextEntry::make('method')->label('Método')->placeholder('—'),
                TextEntry::make('url')->label('URL')->placeholder('—')->columnSpan(2),
            ]),
            Section::make('Datos de la petición')->collapsible()->columnSpanFull()->schema([
                KeyValueEntry::make('input')->hiddenLabel()
                    ->state(fn ($record) => collect($record->input ?? [])->map(fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v)->all()),
            ]),
            Section::make('Stack trace')->collapsible()->collapsed()->columnSpanFull()->schema([
                TextEntry::make('trace')->hiddenLabel()->fontFamily('mono')->size('xs')
                    ->formatStateUsing(fn ($state) => nl2br(e($state)))->html(),
            ]),
        ]);
    }
}
