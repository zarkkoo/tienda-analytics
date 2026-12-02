@props(['product', 'position' => null, 'list' => 'catalog'])
<article class="group bg-white rounded-xl border border-stone-200 overflow-hidden flex flex-col hover:shadow-md hover:border-stone-300 transition">
    <a href="{{ route('products.show', ['product' => $product, 'from' => $list, 'pos' => $position]) }}" class="block aspect-[4/3] overflow-hidden bg-stone-100">
        <x-product-image :product="$product" class="w-full h-full group-hover:scale-105 transition duration-300" />
    </a>
    <div class="p-4 flex flex-col flex-1">
        <p class="text-xs text-stone-500">{{ $product->category->name }}@if($product->brand) · {{ $product->brand }}@endif</p>
        <h3 class="mt-1 font-medium leading-snug">
            <a href="{{ route('products.show', ['product' => $product, 'from' => $list, 'pos' => $position]) }}" class="hover:text-emerald-700">{{ $product->name }}</a>
        </h3>
        <div class="mt-1 flex items-center gap-1 text-xs text-amber-600">
            ★ <span class="text-stone-600">{{ number_format($product->rating, 1, ',') }}</span>
        </div>
        <div class="mt-auto pt-3 flex items-center justify-between">
            <span class="text-lg font-semibold">{{ number_format($product->price, 2, ',', '.') }} €</span>
            @if ($product->isInStock())
                <form method="POST" action="{{ route('cart.add', $product) }}">
                    @csrf
                    <input type="hidden" name="source" value="{{ $list }}">
                    <button class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700">Añadir</button>
                </form>
            @else
                <span class="text-xs text-rose-600 font-medium">Agotado</span>
            @endif
        </div>
    </div>
</article>
