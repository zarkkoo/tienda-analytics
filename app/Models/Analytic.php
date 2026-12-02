<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de eventos de la aplicación identificados por una "key".
 */
class Analytic extends Model
{
    public const UPDATED_AT = null;

    // --- Embudo de un producto hasta la compra ---
    public const PRODUCT_IMPRESSION = 'product.impression'; // aparece en un listado / búsqueda
    public const PRODUCT_CLICK = 'product.click';           // clic desde el listado
    public const PRODUCT_VIEW = 'product.view';             // ficha del producto vista
    public const CART_ADD = 'cart.add';                     // añadido al carrito
    public const CART_VIEW = 'cart.view';                   // carrito visto con el producto
    public const CHECKOUT_START = 'checkout.start';         // inicia el checkout con el producto
    public const PURCHASE = 'product.purchase';             // producto comprado (una línea por producto)

    // --- Otros eventos ---
    public const SEARCH = 'catalog.search';
    public const FILTER = 'catalog.filter';
    public const CART_UPDATE = 'cart.update';
    public const CART_REMOVE = 'cart.remove';
    public const ORDER_PLACED = 'order.placed';
    public const ORDER_STATUS = 'order.status_changed';
    public const USER_REGISTER = 'user.register';
    public const USER_LOGIN = 'user.login';
    public const USER_LOGIN_FAILED = 'user.login_failed';
    public const USER_LOGOUT = 'user.logout';
    public const USER_UPDATE = 'user.update';
    public const USER_DELETE = 'user.delete';

    /** Pasos del embudo, en orden. */
    public const FUNNEL = [
        self::PRODUCT_IMPRESSION => 'Impresión en listado',
        self::PRODUCT_CLICK => 'Clic en listado',
        self::PRODUCT_VIEW => 'Vista de ficha',
        self::CART_ADD => 'Añadido al carrito',
        self::CHECKOUT_START => 'Inicio de checkout',
        self::PURCHASE => 'Compra',
    ];

    protected $fillable = [
        'key', 'user_id', 'session_id', 'product_id', 'order_id', 'value', 'meta',
        'url', 'referrer', 'ip', 'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'value' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public static function keys(): array
    {
        return collect((new \ReflectionClass(self::class))->getConstants())
            ->filter(fn ($v, $k) => is_string($v) && str_contains($v, '.') && ! in_array($k, ['UPDATED_AT', 'CREATED_AT']))
            ->values()
            ->mapWithKeys(fn ($v) => [$v => $v])
            ->all();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeKey(Builder $query, string $key): Builder
    {
        return $query->where('key', $key);
    }
}
