@extends('layouts.app', ['title' => $product->name])

@section('content')
<nav class="text-sm text-stone-500 mb-6">
    <a href="{{ route('products.index') }}" class="hover:text-stone-800">Productos</a>
    <span class="mx-1">/</span>
    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-stone-800">{{ $product->category->name }}</a>
    <span class="mx-1">/</span>
    <span class="text-stone-800">{{ $product->name }}</span>
</nav>

<div class="grid md:grid-cols-2 gap-10 bg-white border border-stone-200 rounded-2xl p-6 md:p-8">
    <figure>
        <div class="aspect-square rounded-xl overflow-hidden bg-stone-100">
            <x-product-image :product="$product" class="w-full h-full" />
        </div>
        @if ($product->image_credit)
            <figcaption class="mt-2 text-xs text-stone-400">
                Foto: @if ($product->image_source_url)<a href="{{ $product->image_source_url }}" target="_blank" rel="noopener" class="hover:underline">{{ $product->image_credit }}</a>@else{{ $product->image_credit }}@endif
            </figcaption>
        @endif
    </figure>

    <div class="flex flex-col">
        <p class="text-sm text-stone-500">{{ $product->brand }}</p>
        <h1 class="text-3xl font-semibold tracking-tight mt-1">{{ $product->name }}</h1>
        <div class="mt-2 flex items-center gap-2 text-sm">
            <span class="text-amber-500">{{ str_repeat('★', (int) round($product->rating)) }}<span class="text-stone-300">{{ str_repeat('★', 5 - (int) round($product->rating)) }}</span></span>
            <span class="text-stone-500">{{ number_format($product->rating, 1, ',') }}</span>
        </div>

        <p class="text-3xl font-semibold mt-6">{{ number_format($product->price, 2, ',', '.') }} €</p>
        <p class="text-sm mt-1 {{ $product->isInStock() ? 'text-emerald-700' : 'text-rose-600' }}">
            {{ $product->isInStock() ? ($product->stock <= 5 ? "¡Solo quedan {$product->stock}!" : 'En stock') : 'Agotado' }}
        </p>

        <div class="prose prose-stone mt-6 text-stone-600 leading-relaxed">{{ $product->description }}</div>

        @if ($product->isInStock())
            <form method="POST" action="{{ route('cart.add', $product) }}" class="mt-8 flex items-center gap-3">
                @csrf
                <input type="hidden" name="source" value="product_page">
                <label class="sr-only" for="quantity">Cantidad</label>
                <input id="quantity" type="number" name="quantity" value="1" min="1" max="{{ min(99, $product->stock) }}"
                       class="w-20 rounded-lg border border-stone-300 px-3 py-2.5 text-sm">
                <button class="flex-1 rounded-lg bg-emerald-600 py-3 text-sm font-semibold text-white hover:bg-emerald-700">Añadir al carrito</button>
            </form>
            @guest
                <p class="text-xs text-stone-500 mt-2">Necesitas <a href="{{ route('login') }}" class="underline">iniciar sesión</a> para comprar.</p>
            @endguest
        @endif
    </div>
</div>

@if ($related->isNotEmpty())
    <section class="mt-12">
        <h2 class="text-xl font-semibold mb-4">También te puede interesar</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach ($related as $i => $item)
                <x-product-card :product="$item" :position="$i + 1" list="related" />
            @endforeach
        </div>
    </section>
@endif
@endsection
