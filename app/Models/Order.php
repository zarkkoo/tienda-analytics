<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'number', 'status', 'total',
        'shipping_name', 'shipping_address', 'shipping_city', 'shipping_postal_code', 'shipping_phone',
        'tracking_number', 'shipped_at', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total' => 'decimal:2',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->number = $order->number ?: 'PED-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        });

        // Fechas de envío/entrega automáticas al cambiar el estado
        static::saving(function (Order $order) {
            if ($order->isDirty('status')) {
                if ($order->status === OrderStatus::Shipped && ! $order->shipped_at) {
                    $order->shipped_at = now();
                }
                if ($order->status === OrderStatus::Delivered && ! $order->delivered_at) {
                    $order->delivered_at = now();
                    $order->shipped_at ??= now();
                }
            }
        });

        // Analítica de cambios de estado de envío
        static::updated(function (Order $order) {
            if ($order->wasChanged('status')) {
                \App\Services\Analytics::track(\App\Models\Analytic::ORDER_STATUS, order: $order, meta: [
                    'from' => $order->getOriginal('status')?->value,
                    'to' => $order->status->value,
                ]);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
