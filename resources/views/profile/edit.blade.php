@extends('layouts.app', ['title' => 'Mi cuenta'])

@section('content')
<h1 class="text-2xl font-semibold mb-6">Mi cuenta</h1>

<div class="grid lg:grid-cols-3 gap-6 items-start">
    <section class="lg:col-span-2 bg-white border border-stone-200 rounded-2xl p-6">
        <h2 class="font-semibold">Datos personales y de envío</h2>
        <form method="POST" action="{{ route('profile.update') }}" class="mt-4 grid sm:grid-cols-2 gap-4">
            @csrf @method('PUT')
            <x-input name="name" label="Nombre" :value="$user->name" required />
            <x-input name="email" type="email" label="Email" :value="$user->email" required />
            <x-input name="phone" label="Teléfono" :value="$user->phone" />
            <x-input name="postal_code" label="Código postal" :value="$user->postal_code" />
            <div class="sm:col-span-2"><x-input name="address" label="Dirección" :value="$user->address" /></div>
            <x-input name="city" label="Ciudad" :value="$user->city" />
            <div class="sm:col-span-2">
                <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">Guardar cambios</button>
            </div>
        </form>
    </section>

    <div class="space-y-6">
        <section class="bg-white border border-stone-200 rounded-2xl p-6">
            <h2 class="font-semibold">Cambiar contraseña</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <x-input name="current_password" type="password" label="Contraseña actual" bag="password" required />
                <x-input name="password" type="password" label="Nueva contraseña" bag="password" required />
                <x-input name="password_confirmation" type="password" label="Repite la nueva" bag="password" required />
                <button class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Actualizar contraseña</button>
            </form>
        </section>

        <section class="bg-white border border-rose-200 rounded-2xl p-6">
            <h2 class="font-semibold text-rose-700">Borrar cuenta</h2>
            <p class="text-sm text-stone-500 mt-1">Se eliminarán tu cuenta y tu carrito. Esta acción no se puede deshacer.</p>
            <form method="POST" action="{{ route('profile.destroy') }}" class="mt-4 space-y-4"
                  onsubmit="return confirm('¿Seguro que quieres borrar tu cuenta? No se puede deshacer.')">
                @csrf @method('DELETE')
                <x-input name="password" type="password" label="Confirma con tu contraseña" bag="deletion" required />
                <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700">Borrar mi cuenta</button>
            </form>
        </section>
    </div>
</div>
@endsection
