<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Número de artículos del carrito disponible en el layout de la tienda
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $view->with('cartCount', $user
                ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', $user->id))->sum('quantity')
                : 0);
        });
    }
}
