@extends('layouts.app', ['title' => 'Crear cuenta'])

@section('content')
<div class="max-w-md mx-auto bg-white border border-stone-200 rounded-2xl p-8">
    <h1 class="text-2xl font-semibold">Crear cuenta</h1>
    <p class="text-sm text-stone-500 mt-1">¿Ya tienes cuenta? <a href="{{ route('login') }}" class="text-emerald-700 hover:underline">Entra</a></p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf
        <x-input name="name" label="Nombre" required autofocus autocomplete="name" />
        <x-input name="email" type="email" label="Email" required autocomplete="email" />
        <x-input name="password" type="password" label="Contraseña" required autocomplete="new-password" />
        <x-input name="password_confirmation" type="password" label="Repite la contraseña" required autocomplete="new-password" />
        <button class="w-full rounded-lg bg-emerald-600 py-2.5 text-sm font-medium text-white hover:bg-emerald-700">Crear cuenta</button>
    </form>
</div>
@endsection
