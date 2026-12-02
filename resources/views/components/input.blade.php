@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default'])
<label class="block">
    <span class="block text-sm font-medium text-stone-700 mb-1">{{ $label }}</span>
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
        {{ $attributes->merge(['class' => 'w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none']) }}>
    @error($name, $bag)
        <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
    @enderror
</label>
