@props(['product', 'class' => ''])
@if ($product->image_url)
    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" class="object-cover {{ $class }}">
@else
    <div class="flex items-center justify-center bg-gradient-to-br from-emerald-100 to-stone-200 text-emerald-800/50 text-4xl font-bold {{ $class }}">
        {{ mb_substr($product->name, 0, 1) }}
    </div>
@endif
