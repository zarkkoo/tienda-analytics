<?php

namespace App\Http\Controllers;

use App\Models\Analytic;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Analytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $cart = $request->user()->getOrCreateCart()->load('items.product.category');

        foreach ($cart->items as $item) {
            Analytics::track(Analytic::CART_VIEW, product: $item->product, meta: ['quantity' => $item->quantity]);
        }

        return view('cart.index', compact('cart'));
    }

    public function add(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $data = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:99']]);
        $quantity = $data['quantity'] ?? 1;

        $cart = $request->user()->getOrCreateCart();
        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);
        $newQuantity = min(($item->quantity ?? 0) + $quantity, $product->stock);

        if ($newQuantity < 1) {
            return back()->with('error', 'Este producto está agotado.');
        }

        $item->quantity = $newQuantity;
        $item->save();

        Analytics::track(Analytic::CART_ADD, product: $product, value: (float) $product->price * $quantity, meta: [
            'quantity' => $quantity,
            'source' => $request->input('source', 'product_page'),
        ]);

        return back()->with('success', "«{$product->name}» añadido al carrito.");
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        $old = $item->quantity;
        $item->update(['quantity' => min($data['quantity'], $item->product->stock)]);

        Analytics::track(Analytic::CART_UPDATE, product: $item->product, meta: ['from' => $old, 'to' => $item->quantity]);

        return back()->with('success', 'Carrito actualizado.');
    }

    public function remove(Request $request, CartItem $item): RedirectResponse
    {
        $this->authorizeItem($request, $item);

        Analytics::track(Analytic::CART_REMOVE, product: $item->product, meta: ['quantity' => $item->quantity]);
        $item->delete();

        return back()->with('success', 'Producto eliminado del carrito.');
    }

    private function authorizeItem(Request $request, CartItem $item): void
    {
        abort_unless($item->cart->user_id === $request->user()->id, 403);
    }
}
