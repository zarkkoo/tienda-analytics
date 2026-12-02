@extends('layouts.app', ['title' => 'Entrar'])

@section('content')
<div class="max-w-md mx-auto bg-white border border-stone-200 rounded-2xl p-8">
    <h1 class="text-2xl font-semibold">Entrar</h1>
    <p class="text-sm text-stone-500 mt-1">¿No tienes cuenta? <a href="{{ route('register') }}" class="text-emerald-700 hover:underline">Regístrate</a></p>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <x-input name="email" type="email" label="Email" required autofocus autocomplete="email" />
        <x-input name="password" type="password" label="Contraseña" required autocomplete="current-password" />
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="remember" class="rounded border-stone-300 text-emerald-600"> Recordarme
        </label>
        <button class="w-full rounded-lg bg-emerald-600 py-2.5 text-sm font-medium text-white hover:bg-emerald-700">Entrar</button>
    </form>
</div>
@endsection
