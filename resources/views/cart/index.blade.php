@extends('layouts.app', ['title' => 'Carrito'])

@section('content')
<h1 class="text-2xl font-semibold mb-6">Tu carrito</h1>

@error('cart')
    <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
@enderror

@if ($cart->items->isEmpty())
    <div class="bg-white border border-dashed border-stone-300 rounded-2xl p-12 text-center text-stone-500">
        Tu carrito está vacío.
        <a href="{{ route('products.index') }}" class="block mt-2 text-emerald-700 hover:underline">Ir al catálogo</a>
    </div>
@else
    <div class="grid lg:grid-cols-3 gap-6 items-start">
        <ul class="lg:col-span-2 bg-white border border-stone-200 rounded-2xl divide-y divide-stone-100">
            @foreach ($cart->items as $item)
                <li class="p-4 flex gap-4 items-center">
                    <a href="{{ route('products.show', $item->product) }}" class="size-20 shrink-0 rounded-lg overflow-hidden bg-stone-100">
                        <x-product-image :product="$item->product" class="w-full h-full" />
                    </a>
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('products.show', $item->product) }}" class="font-medium hover:text-emerald-700">{{ $item->product->name }}</a>
                        <p class="text-xs text-stone-500">{{ $item->product->category->name }} · {{ number_format($item->product->price, 2, ',', '.') }} €/ud.</p>
                        <div class="mt-2 flex items-center gap-3">
                            <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-1">
                                @csrf @method('PATCH')
                                <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ min(99, $item->product->stock) }}" class="w-16 rounded-md border border-stone-300 px-2 py-1 text-sm" onchange="this.form.submit()">
                            </form>
                            <form method="POST" action="{{ route('cart.remove', $item) }}">
                                @csrf @method('DELETE')
                                <button class="text-xs text-rose-600 hover:underline">Eliminar</button>
                            </form>
                        </div>
                    </div>
                    <span class="font-semibold whitespace-nowrap">{{ number_format($item->subtotal(), 2, ',', '.') }} €</span>
                </li>
            @endforeach
        </ul>

        <aside class="bg-white border border-stone-200 rounded-2xl p-6 lg:sticky lg:top-24">
            <h2 class="font-semibold">Resumen</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-stone-500">Artículos</dt><dd>{{ $cart->itemsCount() }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Envío</dt><dd class="text-emerald-700">Gratis</dd></div>
                <div class="flex justify-between border-t border-stone-100 pt-3 text-base font-semibold"><dt>Total</dt><dd>{{ number_format($cart->total(), 2, ',', '.') }} €</dd></div>
            </dl>
            <a href="{{ route('checkout') }}" class="mt-6 block text-center rounded-lg bg-emerald-600 py-3 text-sm font-semibold text-white hover:bg-emerald-700">Tramitar pedido</a>
            <a href="{{ route('products.index') }}" class="mt-2 block text-center text-sm text-stone-500 hover:text-stone-800">Seguir comprando</a>
        </aside>
    </div>
@endif
@endsection
