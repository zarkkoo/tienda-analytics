<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Analytic;
use App\Models\Order;
use App\Models\Product;
use App\Services\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()->withCount('items')->latest()->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('orders.show', ['order' => $order->load('items.product')]);
    }

    /** Formulario de checkout: datos de envío + resumen. */
    public function checkout(Request $request): View|RedirectResponse
    {
        $cart = $request->user()->getOrCreateCart()->load('items.product');

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Tu carrito está vacío.');
        }

        foreach ($cart->items as $item) {
            Analytics::track(Analytic::CHECKOUT_START, product: $item->product, value: $item->subtotal(), meta: ['quantity' => $item->quantity]);
        }

        return view('orders.checkout', ['cart' => $cart, 'user' => $request->user()]);
    }

    /** Confirma la compra (pago simulado). */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shipping_name' => ['required', 'string', 'max:255'],
            'shipping_address' => ['required', 'string', 'max:255'],
            'shipping_city' => ['required', 'string', 'max:255'],
            'shipping_postal_code' => ['required', 'string', 'max:20'],
            'shipping_phone' => ['nullable', 'string', 'max:30'],
            'save_address' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $cart = $user->getOrCreateCart()->load('items.product');

        if ($cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Tu carrito está vacío.');
        }

        $order = DB::transaction(function () use ($cart, $user, $data) {
            // Bloqueo y comprobación de stock
            $products = Product::whereIn('id', $cart->items->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');

            foreach ($cart->items as $item) {
                $product = $products[$item->product_id];
                if (! $product->is_active || $product->stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "No hay stock suficiente de «{$product->name}» (quedan {$product->stock}).",
                    ]);
                }
            }

            $order = $user->orders()->create([
                ...collect($data)->except('save_address')->all(),
                'status' => OrderStatus::Paid,
                'total' => $cart->total(),
            ]);

            foreach ($cart->items as $item) {
                $product = $products[$item->product_id];
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $item->quantity,
                    'subtotal' => $product->price * $item->quantity,
                ]);
                $product->decrement('stock', $item->quantity);
            }

            $cart->items()->delete();

            return $order;
        });

        if ($request->boolean('save_address')) {
            $user->update([
                'address' => $data['shipping_address'],
                'city' => $data['shipping_city'],
                'postal_code' => $data['shipping_postal_code'],
                'phone' => $data['shipping_phone'] ?? $user->phone,
            ]);
        }

        // --- Analíticas de compra ---
        Analytics::track(Analytic::ORDER_PLACED, order: $order, value: (float) $order->total, meta: ['items' => $order->items->count()]);
        foreach ($order->items as $item) {
            Analytics::track(Analytic::PURCHASE, product: $item->product, order: $order, value: (float) $item->subtotal, meta: ['quantity' => $item->quantity]);
        }

        return redirect()->route('orders.show', $order)->with('success', '¡Gracias por tu compra! Pedido '.$order->number.' confirmado.');
    }
}
