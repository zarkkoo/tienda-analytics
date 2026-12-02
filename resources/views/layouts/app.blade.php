<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-stone-800 antialiased flex flex-col">
    <header class="bg-white border-b border-stone-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center gap-6">
            <a href="{{ route('products.index') }}" class="flex items-center gap-2 font-semibold text-lg tracking-tight shrink-0">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-emerald-600 text-white text-sm font-bold">T</span>
                Tienda
            </a>

            <form action="{{ route('products.index') }}" method="GET" class="flex-1 max-w-xl">
                <label class="relative block">
                    <span class="sr-only">Buscar productos</span>
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-stone-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z"/></svg>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar productos, marcas…"
                           class="w-full rounded-full border border-stone-300 bg-stone-50 pl-9 pr-4 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none">
                </label>
            </form>

            <nav class="ml-auto flex items-center gap-1 text-sm">
                @auth
                    <a href="{{ route('orders.index') }}" class="px-3 py-2 rounded-md hover:bg-stone-100 {{ request()->routeIs('orders.*') ? 'text-emerald-700 font-medium' : '' }}">Pedidos</a>
                    <a href="{{ route('profile.edit') }}" class="px-3 py-2 rounded-md hover:bg-stone-100 {{ request()->routeIs('profile.*') ? 'text-emerald-700 font-medium' : '' }}">Mi cuenta</a>
                    @if (auth()->user()->is_admin)
                        <a href="/admin" class="px-3 py-2 rounded-md hover:bg-stone-100 text-amber-700">Admin</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="px-3 py-2 rounded-md hover:bg-stone-100 text-stone-500">Salir</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-2 rounded-md hover:bg-stone-100">Entrar</a>
                    <a href="{{ route('register') }}" class="px-3 py-2 rounded-md bg-stone-900 text-white hover:bg-stone-700">Crear cuenta</a>
                @endauth
                <a href="{{ route('cart.index') }}" class="relative ml-2 inline-flex items-center gap-2 px-3 py-2 rounded-md hover:bg-stone-100" aria-label="Carrito">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/></svg>
                    @if ($cartCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-emerald-600 text-white text-xs font-semibold flex items-center justify-center">{{ $cartCount }}</span>
                    @endif
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 py-8">
        @if (session('success'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-stone-200 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 text-xs text-stone-500 flex justify-between">
            <span>&copy; {{ date('Y') }} {{ config('app.name') }}</span>
            <span>Pago simulado · Proyecto de demostración</span>
        </div>
    </footer>
</body>
</html>
