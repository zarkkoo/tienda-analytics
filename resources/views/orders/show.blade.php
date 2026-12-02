@extends('layouts.app', ['title' => 'Pedido '.$order->number])

@section('content')
<a href="{{ route('orders.index') }}" class="text-sm text-stone-500 hover:text-stone-800">← Mis pedidos</a>

<div class="flex flex-wrap items-center justify-between gap-4 mt-2 mb-6">
    <div>
        <h1 class="text-2xl font-semibold">Pedido {{ $order->number }}</h1>
        <p class="text-sm text-stone-500">Realizado el {{ $order->created_at->format('d/m/Y \a \l\a\s H:i') }}</p>
    </div>
    <span class="rounded-full px-3 py-1 text-sm font-medium {{ $order->status->badgeClasses() }}">{{ $order->status->getLabel() }}</span>
</div>

{{-- Seguimiento del envío --}}
<section class="bg-white border border-stone-200 rounded-2xl p-6 mb-6">
    <h2 class="font-semibold mb-5">Estado del envío</h2>
    @if ($order->status === \App\Enums\OrderStatus::Cancelled)
        <p class="text-sm text-rose-700">Este pedido ha sido cancelado.</p>
    @else
        @php $current = $order->status->stepIndex(); @endphp
        <ol class="grid grid-cols-4 gap-2">
            @foreach (\App\Enums\OrderStatus::trackingSteps() as $i => $step)
                <li class="flex flex-col items-center text-center">
                    <div class="w-full flex items-center">
                        <div class="h-1 flex-1 {{ $i === 0 ? 'invisible' : ($i <= $current ? 'bg-emerald-500' : 'bg-stone-200') }}"></div>
                        <div class="size-8 rounded-full flex items-center justify-center text-xs font-semibold {{ $i <= $current ? 'bg-emerald-600 text-white' : 'bg-stone-200 text-stone-500' }}">{{ $i + 1 }}</div>
                        <div class="h-1 flex-1 {{ $i === 3 ? 'invisible' : ($i < $current ? 'bg-emerald-500' : 'bg-stone-200') }}"></div>
                    </div>
                    <span class="mt-2 text-xs {{ $i <= $current ? 'text-stone-800 font-medium' : 'text-stone-400' }}">{{ $step->getLabel() }}</span>
                </li>
            @endforeach
        </ol>
        <dl class="mt-6 grid sm:grid-cols-3 gap-4 text-sm">
            <div><dt class="text-stone-500">Nº de seguimiento</dt><dd class="font-medium">{{ $order->tracking_number ?? '—' }}</dd></div>
            <div><dt class="text-stone-500">Enviado</dt><dd class="font-medium">{{ $order->shipped_at?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt class="text-stone-500">Entregado</dt><dd class="font-medium">{{ $order->delivered_at?->format('d/m/Y') ?? '—' }}</dd></div>
        </dl>
    @endif
</section>

<div class="grid lg:grid-cols-3 gap-6 items-start">
    <section class="lg:col-span-2 bg-white border border-stone-200 rounded-2xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-xs uppercase tracking-wide text-stone-500">
                <tr><th class="px-4 py-3">Producto</th><th class="px-4 py-3">Precio</th><th class="px-4 py-3">Cant.</th><th class="px-4 py-3 text-right">Subtotal</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="px-4 py-3">
                            @if ($item->product)
                                <a href="{{ route('products.show', $item->product) }}" class="hover:text-emerald-700">{{ $item->product_name }}</a>
                            @else
                                {{ $item->product_name }}
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ number_format($item->unit_price, 2, ',', '.') }} €</td>
                        <td class="px-4 py-3">{{ $item->quantity }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format($item->subtotal, 2, ',', '.') }} €</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t border-stone-200 font-semibold"><td colspan="3" class="px-4 py-3">Total</td><td class="px-4 py-3 text-right">{{ number_format($order->total, 2, ',', '.') }} €</td></tr>
            </tfoot>
        </table>
    </section>

    <aside class="bg-white border border-stone-200 rounded-2xl p-6 text-sm">
        <h2 class="font-semibold mb-3">Envío a</h2>
        <p>{{ $order->shipping_name }}</p>
        <p class="text-stone-600">{{ $order->shipping_address }}</p>
        <p class="text-stone-600">{{ $order->shipping_postal_code }} {{ $order->shipping_city }}</p>
        @if ($order->shipping_phone)<p class="text-stone-600 mt-1">Tel. {{ $order->shipping_phone }}</p>@endif
    </aside>
</div>
@endsection
