<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

/**
 * Registro de errores de la aplicación.
 * (Se llama ExceptionLog para no chocar con la clase nativa \Exception de PHP.)
 */
class ExceptionLog extends Model
{
    protected $fillable = [
        'type', 'message', 'code', 'file', 'line', 'trace', 'url', 'method', 'input',
        'user_id', 'ip', 'user_agent', 'resolved',
    ];

    protected function casts(): array
    {
        return [
            'input' => 'array',
            'resolved' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Guarda una excepción. Nunca lanza: si falla la BD, no debe romper el reporte original. */
    public static function record(Throwable $e): void
    {
        try {
            $request = app()->runningInConsole() ? null : request();

            static::create([
                'type' => $e::class,
                'message' => mb_substr($e->getMessage(), 0, 5000),
                'code' => (string) $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => mb_substr($e->getTraceAsString(), 0, 60000),
                'url' => $request?->fullUrl(),
                'method' => $request?->method(),
                'input' => $request?->except(['password', 'password_confirmation', 'current_password', '_token']),
                'user_id' => $request?->user()?->id,
                'ip' => $request?->ip(),
                'user_agent' => mb_substr((string) $request?->userAgent(), 0, 512),
            ]);
        } catch (Throwable) {
            // Ignorado a propósito
        }
    }
}
