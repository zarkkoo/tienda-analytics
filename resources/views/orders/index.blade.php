@extends('layouts.app', ['title' => 'Mis pedidos'])

@section('content')
<h1 class="text-2xl font-semibold mb-6">Mis pedidos</h1>

@if ($orders->isEmpty())
    <div class="bg-white border border-dashed border-stone-300 rounded-2xl p-12 text-center text-stone-500">
        Todavía no has hecho ningún pedido.
        <a href="{{ route('products.index') }}" class="block mt-2 text-emerald-700 hover:underline">Ver productos</a>
    </div>
@else
    <div class="bg-white border border-stone-200 rounded-2xl overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-xs uppercase tracking-wide text-stone-500">
                <tr>
                    <th class="px-4 py-3">Pedido</th>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Artículos</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($orders as $order)
                    <tr class="hover:bg-stone-50">
                        <td class="px-4 py-3"><a href="{{ route('orders.show', $order) }}" class="font-medium text-emerald-700 hover:underline">{{ $order->number }}</a></td>
                        <td class="px-4 py-3 text-stone-500">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $order->items_count }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $order->status->badgeClasses() }}">{{ $order->status->getLabel() }}</span></td>
                        <td class="px-4 py-3 text-right font-medium">{{ number_format($order->total, 2, ',', '.') }} €</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $orders->links() }}</div>
@endif
@endsection
