<?php

namespace App\Services;

use App\Models\Analytic;
use App\Models\ExceptionLog;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Punto único para registrar eventos de analítica.
 *
 * Analytics::track(Analytic::PRODUCT_VIEW, product: $product);
 */
class Analytics
{
    public static function track(
        string $key,
        ?Product $product = null,
        ?Order $order = null,
        ?float $value = null,
        array $meta = [],
        ?int $userId = null,
    ): ?Analytic {
        try {
            $request = app()->runningInConsole() ? null : request();

            return Analytic::create([
                'key' => $key,
                'user_id' => $userId ?? Auth::id(),
                'session_id' => $request?->hasSession() ? $request->session()->getId() : null,
                'product_id' => $product?->id,
                'order_id' => $order?->id,
                'value' => $value,
                'meta' => $meta ?: null,
                'url' => $request?->fullUrl(),
                'referrer' => $request?->headers->get('referer'),
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 512) : null,
            ]);
        } catch (Throwable $e) {
            // La analítica nunca debe romper la tienda, pero sí dejamos constancia del error.
            ExceptionLog::record($e);

            return null;
        }
    }

    /** Registra el mismo evento para varios productos (p. ej. impresiones de un listado). */
    public static function trackMany(string $key, iterable $products, array $meta = []): void
    {
        foreach ($products as $position => $product) {
            static::track($key, product: $product, meta: $meta + ['position' => $position + 1]);
        }
    }
}
