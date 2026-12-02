<?php

namespace App\Http\Controllers;

use App\Models\Analytic;
use App\Models\Category;
use App\Models\Product;
use App\Services\Analytics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
            'brands' => ['nullable', 'array'],
            'brands.*' => ['string', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_rating' => ['nullable', 'numeric', 'between:0,5'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:featured,price_asc,price_desc,rating,newest,name'],
        ]);

        $products = Product::active()
            ->with('category')
            ->filter($filters)
            ->paginate(12)
            ->withQueryString();

        // --- Analíticas del catálogo ---
        if (filled($filters['q'] ?? null)) {
            Analytics::track(Analytic::SEARCH, meta: ['term' => $filters['q'], 'results' => $products->total()]);
        }

        $activeFilters = collect($filters)->except(['q', 'sort'])->filter(fn ($v) => filled($v))->all();
        if ($activeFilters) {
            Analytics::track(Analytic::FILTER, meta: $activeFilters + ['results' => $products->total()]);
        }

        Analytics::trackMany(Analytic::PRODUCT_IMPRESSION, $products->getCollection(), [
            'list' => filled($filters['q'] ?? null) ? 'search' : 'catalog',
            'page' => $products->currentPage(),
        ]);

        return view('products.index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => Category::withCount(['products' => fn ($q) => $q->active()])->orderBy('name')->get(),
            'brands' => Product::active()->whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand'),
            'priceRange' => [
                'min' => (int) floor((float) Product::active()->min('price')),
                'max' => (int) ceil((float) Product::active()->max('price')),
            ],
        ]);
    }

    public function show(Request $request, Product $product): View
    {
        abort_unless($product->is_active, 404);

        // Clic desde un listado (los enlaces del catálogo llevan ?from=...&pos=...)
        if ($request->filled('from')) {
            Analytics::track(Analytic::PRODUCT_CLICK, product: $product, meta: [
                'list' => $request->string('from')->limit(30)->toString(),
                'position' => $request->integer('pos') ?: null,
            ]);
        }

        Analytics::track(Analytic::PRODUCT_VIEW, product: $product, value: (float) $product->price);

        $related = Product::active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        Analytics::trackMany(Analytic::PRODUCT_IMPRESSION, $related, ['list' => 'related']);

        return view('products.show', compact('product', 'related'));
    }
}
