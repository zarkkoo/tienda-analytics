@extends('layouts.app', ['title' => 'Productos'])

@section('content')
@php
    $currentCategory = $categories->firstWhere('slug', $filters['category'] ?? null);
@endphp

<div class="flex flex-col lg:flex-row gap-8">
    {{-- Filtros --}}
    <aside class="lg:w-64 shrink-0">
        <form method="GET" action="{{ route('products.index') }}" id="filters" class="space-y-6 bg-white border border-stone-200 rounded-2xl p-5 lg:sticky lg:top-24">
            @if (filled($filters['q'] ?? null))
                <input type="hidden" name="q" value="{{ $filters['q'] }}">
            @endif

            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">Categorías</h3>
                <ul class="space-y-1 text-sm">
                    <li>
                        <label class="flex items-center justify-between gap-2 cursor-pointer rounded px-2 py-1 hover:bg-stone-50">
                            <span class="flex items-center gap-2"><input type="radio" name="category" value="" @checked(empty($filters['category'])) class="text-emerald-600" onchange="this.form.submit()"> Todas</span>
                        </label>
                    </li>
                    @foreach ($categories as $category)
                        <li>
                            <label class="flex items-center justify-between gap-2 cursor-pointer rounded px-2 py-1 hover:bg-stone-50">
                                <span class="flex items-center gap-2"><input type="radio" name="category" value="{{ $category->slug }}" @checked(($filters['category'] ?? null) === $category->slug) class="text-emerald-600" onchange="this.form.submit()"> {{ $category->name }}</span>
                                <span class="text-xs text-stone-400">{{ $category->products_count }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">Precio (€)</h3>
                <div class="flex items-center gap-2">
                    <input type="number" name="min_price" min="0" step="1" value="{{ $filters['min_price'] ?? '' }}" placeholder="{{ $priceRange['min'] }}" class="w-full rounded-lg border border-stone-300 px-2 py-1.5 text-sm">
                    <span class="text-stone-400">–</span>
                    <input type="number" name="max_price" min="0" step="1" value="{{ $filters['max_price'] ?? '' }}" placeholder="{{ $priceRange['max'] }}" class="w-full rounded-lg border border-stone-300 px-2 py-1.5 text-sm">
                </div>
            </div>

            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">Marca</h3>
                <div class="space-y-1 text-sm max-h-44 overflow-y-auto pr-1">
                    @foreach ($brands as $brand)
                        <label class="flex items-center gap-2 cursor-pointer px-2 py-0.5">
                            <input type="checkbox" name="brands[]" value="{{ $brand }}" @checked(in_array($brand, $filters['brands'] ?? [])) class="rounded text-emerald-600"> {{ $brand }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wide text-stone-500 mb-2">Valoración mínima</h3>
                <select name="min_rating" class="w-full rounded-lg border border-stone-300 px-2 py-1.5 text-sm">
                    <option value="">Cualquiera</option>
                    @foreach ([4.5, 4, 3.5, 3] as $r)
                        <option value="{{ $r }}" @selected(($filters['min_rating'] ?? null) == $r)>★ {{ number_format($r, 1, ',') }} o más</option>
                    @endforeach
                </select>
            </div>

            <label class="flex items-center gap-2 text-sm cursor-pointer">
                <input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock'] ?? false) class="rounded text-emerald-600"> Solo con stock
            </label>

            <div class="flex gap-2">
                <button class="flex-1 rounded-lg bg-emerald-600 py-2 text-sm font-medium text-white hover:bg-emerald-700">Aplicar</button>
                <a href="{{ route('products.index') }}" class="rounded-lg border border-stone-300 px-3 py-2 text-sm hover:bg-stone-50">Limpiar</a>
            </div>
        </form>
    </aside>

    {{-- Resultados --}}
    <section class="flex-1 min-w-0">
        <div class="flex flex-wrap items-end justify-between gap-4 mb-5">
            <div>
                <h1 class="text-2xl font-semibold">
                    @if (filled($filters['q'] ?? null))
                        Resultados para «{{ $filters['q'] }}»
                    @else
                        {{ $currentCategory?->name ?? 'Todos los productos' }}
                    @endif
                </h1>
                <p class="text-sm text-stone-500">{{ $products->total() }} {{ $products->total() === 1 ? 'producto' : 'productos' }}</p>
            </div>
            <label class="text-sm flex items-center gap-2">
                <span class="text-stone-500">Ordenar por</span>
                <select form="filters" name="sort" onchange="this.form.submit()"
                        class="rounded-lg border border-stone-300 bg-white px-2 py-1.5 text-sm">
                    @foreach (['featured' => 'Destacados', 'price_asc' => 'Precio: menor a mayor', 'price_desc' => 'Precio: mayor a menor', 'rating' => 'Mejor valorados', 'newest' => 'Novedades', 'name' => 'Nombre A–Z'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'featured') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        @if ($products->isEmpty())
            <div class="bg-white border border-dashed border-stone-300 rounded-2xl p-12 text-center text-stone-500">
                No hay productos que coincidan con tu búsqueda.
                <a href="{{ route('products.index') }}" class="block mt-2 text-emerald-700 hover:underline">Ver todo el catálogo</a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                @foreach ($products as $i => $product)
                    <x-product-card :product="$product" :position="$products->firstItem() + $i" :list="filled($filters['q'] ?? null) ? 'search' : 'catalog'" />
                @endforeach
            </div>
            <div class="mt-8">{{ $products->links() }}</div>
        @endif
    </section>
</div>
@endsection
