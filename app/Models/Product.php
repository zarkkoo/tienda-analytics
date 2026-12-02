<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'slug', 'brand', 'description', 'price', 'stock',
        'image_url', 'image_credit', 'image_source_url', 'rating', 'is_active', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'rating' => 'decimal:1',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->slug = $product->slug ?: Str::slug($product->name).'-'.Str::lower(Str::random(4));
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function analytics(): HasMany
    {
        return $this->hasMany(Analytic::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Aplica los filtros del buscador: texto, categoría, marca, precio, stock y orden.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $q->where(fn (Builder $w) => $w
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%"));
            })
            ->when($filters['category'] ?? null, fn (Builder $q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($filters['brands'] ?? null, fn (Builder $q, array $brands) => $q->whereIn('brand', $brands))
            ->when(is_numeric($filters['min_price'] ?? null), fn (Builder $q) => $q->where('price', '>=', $filters['min_price']))
            ->when(is_numeric($filters['max_price'] ?? null), fn (Builder $q) => $q->where('price', '<=', $filters['max_price']))
            ->when(is_numeric($filters['min_rating'] ?? null), fn (Builder $q) => $q->where('rating', '>=', $filters['min_rating']))
            ->when($filters['in_stock'] ?? false, fn (Builder $q) => $q->where('stock', '>', 0))
            ->when($filters['sort'] ?? 'featured', function (Builder $q, string $sort) {
                match ($sort) {
                    'price_asc' => $q->orderBy('price'),
                    'price_desc' => $q->orderByDesc('price'),
                    'rating' => $q->orderByDesc('rating'),
                    'newest' => $q->latest(),
                    'name' => $q->orderBy('name'),
                    default => $q->orderByDesc('is_featured')->orderBy('name'),
                };
            });
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }
}
