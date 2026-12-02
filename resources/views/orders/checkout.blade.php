@extends('layouts.app', ['title' => 'Checkout'])

@section('content')
<h1 class="text-2xl font-semibold mb-6">Finalizar compra</h1>

@error('cart')
    <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
@enderror

<form method="POST" action="{{ route('checkout.store') }}" class="grid lg:grid-cols-3 gap-6 items-start">
    @csrf
    <section class="lg:col-span-2 bg-white border border-stone-200 rounded-2xl p-6">
        <h2 class="font-semibold">Dirección de envío</h2>
        <div class="mt-4 grid sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2"><x-input name="shipping_name" label="Nombre completo" :value="$user->name" required /></div>
            <div class="sm:col-span-2"><x-input name="shipping_address" label="Dirección" :value="$user->address" required /></div>
            <x-input name="shipping_city" label="Ciudad" :value="$user->city" required />
            <x-input name="shipping_postal_code" label="Código postal" :value="$user->postal_code" required />
            <x-input name="shipping_phone" label="Teléfono (opcional)" :value="$user->phone" />
        </div>
        <label class="mt-4 flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="save_address" value="1" class="rounded text-emerald-600" @checked(! $user->address)> Guardar esta dirección en mi cuenta
        </label>

        <h2 class="font-semibold mt-8">Pago</h2>
        <p class="mt-2 text-sm text-stone-500 rounded-lg bg-stone-50 border border-stone-200 p-3">
            Pago simulado: al confirmar, el pedido se marca como <strong>Pagado</strong> automáticamente.
        </p>
    </section>

    <aside class="bg-white border border-stone-200 rounded-2xl p-6 lg:sticky lg:top-24">
        <h2 class="font-semibold">Tu pedido</h2>
        <ul class="mt-4 space-y-2 text-sm">
            @foreach ($cart->items as $item)
                <li class="flex justify-between gap-3">
                    <span class="text-stone-600">{{ $item->quantity }} × {{ $item->product->name }}</span>
                    <span class="whitespace-nowrap">{{ number_format($item->subtotal(), 2, ',', '.') }} €</span>
                </li>
            @endforeach
        </ul>
        <div class="flex justify-between border-t border-stone-100 mt-4 pt-3 font-semibold">
            <span>Total</span><span>{{ number_format($cart->total(), 2, ',', '.') }} €</span>
        </div>
        <button class="mt-6 w-full rounded-lg bg-emerald-600 py-3 text-sm font-semibold text-white hover:bg-emerald-700">Confirmar y pagar</button>
    </aside>
</form>
@endsection
