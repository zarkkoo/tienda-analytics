<?php

use App\Enums\OrderStatus;
use App\Models\Analytic;
use App\Models\Category;
use App\Models\ExceptionLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;


function makeProduct(array $attrs = []): Product
{
    $category = Category::firstOrCreate(['slug' => 'test'], ['name' => 'Test']);

    return Product::create($attrs + [
        'category_id' => $category->id,
        'name' => 'Producto '.fake()->unique()->word(),
        'brand' => 'Marca',
        'price' => 10,
        'stock' => 10,
    ]);
}

it('registra, inicia sesión, actualiza datos y borra la cuenta', function () {
    $this->post('/registro', [
        'name' => 'Ana', 'email' => 'ana@test.com',
        'password' => 'secreto123', 'password_confirmation' => 'secreto123',
    ])->assertRedirect(route('products.index'));

    $user = User::where('email', 'ana@test.com')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    expect(Analytic::where('key', Analytic::USER_REGISTER)->where('user_id', $user->id)->exists())->toBeTrue();

    $this->put('/cuenta', ['name' => 'Ana López', 'email' => 'ana@test.com', 'city' => 'Bilbao'])->assertSessionHasNoErrors();
    expect($user->fresh()->city)->toBe('Bilbao');

    $this->post('/logout');
    $this->post('/login', ['email' => 'ana@test.com', 'password' => 'mala'])->assertSessionHasErrors('email');
    expect(Analytic::where('key', Analytic::USER_LOGIN_FAILED)->count())->toBe(1);

    $this->post('/login', ['email' => 'ana@test.com', 'password' => 'secreto123']);
    $this->assertAuthenticated();

    $this->delete('/cuenta', ['password' => 'secreto123'])->assertRedirect(route('products.index'));
    $this->assertGuest();
    expect(User::where('email', 'ana@test.com')->exists())->toBeFalse()
        ->and(Analytic::where('key', Analytic::USER_DELETE)->exists())->toBeTrue();
});

it('busca y filtra productos registrando impresiones', function () {
    $a = makeProduct(['name' => 'Auriculares rojos', 'price' => 50]);
    makeProduct(['name' => 'Lámpara', 'price' => 20]);

    $this->get('/?q=auriculares&max_price=60')
        ->assertOk()
        ->assertSee('Auriculares rojos')
        ->assertDontSee('Lámpara');

    expect(Analytic::where('key', Analytic::SEARCH)->first()->meta['term'])->toBe('auriculares')
        ->and(Analytic::where('key', Analytic::PRODUCT_IMPRESSION)->where('product_id', $a->id)->count())->toBe(1);
});

it('recorre el embudo completo hasta la compra', function () {
    $user = User::factory()->create();
    $product = makeProduct(['price' => 15, 'stock' => 5]);

    $this->actingAs($user);
    $this->get(route('products.show', ['product' => $product, 'from' => 'catalog', 'pos' => 1]))->assertOk();
    $this->post(route('cart.add', $product), ['quantity' => 2])->assertSessionHas('success');
    $this->get(route('cart.index'))->assertOk()->assertSee($product->name);
    $this->get(route('checkout'))->assertOk();

    $this->post(route('checkout.store'), [
        'shipping_name' => 'Ana', 'shipping_address' => 'Calle 1',
        'shipping_city' => 'Madrid', 'shipping_postal_code' => '28001',
    ])->assertRedirect();

    $order = Order::firstOrFail();
    expect($order->status)->toBe(OrderStatus::Paid)
        ->and((float) $order->total)->toBe(30.0)
        ->and($product->fresh()->stock)->toBe(3)
        ->and($user->fresh()->cart->items()->count())->toBe(0);

    foreach ([Analytic::PRODUCT_CLICK, Analytic::PRODUCT_VIEW, Analytic::CART_ADD, Analytic::CART_VIEW, Analytic::CHECKOUT_START, Analytic::PURCHASE] as $key) {
        expect(Analytic::where('key', $key)->where('product_id', $product->id)->exists())->toBeTrue("Falta el evento {$key}");
    }

    $this->get(route('orders.show', $order))->assertOk()->assertSee($order->number);

    // Cambio de estado de envío → analítica
    $order->update(['status' => OrderStatus::Shipped]);
    expect($order->fresh()->shipped_at)->not->toBeNull()
        ->and(Analytic::where('key', Analytic::ORDER_STATUS)->exists())->toBeTrue();
});

it('no deja ver pedidos ni items de otros usuarios', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $product = makeProduct();

    $item = $owner->getOrCreateCart()->items()->create(['product_id' => $product->id, 'quantity' => 1]);
    $this->actingAs($other)->delete(route('cart.remove', $item))->assertForbidden();
});

it('guarda las excepciones en exception_logs', function () {
    report(new RuntimeException('Fallo de prueba'));

    expect(ExceptionLog::where('message', 'Fallo de prueba')->exists())->toBeTrue();
});

it('solo los administradores acceden al panel y ven el dashboard', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();

    $admin = User::factory()->create(['is_admin' => true]);
    makeProduct();
    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Analíticas de la tienda');

    foreach (['/admin/products', '/admin/orders', '/admin/users', '/admin/analytics', '/admin/exception-logs', '/admin/categories'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('renderiza todos los widgets de analíticas con datos', function () {
    $this->seed();
    $this->actingAs(User::where('email', 'admin@tienda.test')->first());
    $filters = ['startDate' => now()->subDays(29)->toDateString(), 'endDate' => now()->toDateString(), 'product' => null];

    foreach ([
        \App\Filament\Widgets\ShopStatsOverview::class,
        \App\Filament\Widgets\ProductFunnelChart::class,
        \App\Filament\Widgets\EventsOverTimeChart::class,
        \App\Filament\Widgets\OrdersByStatusChart::class,
        \App\Filament\Widgets\TopSearchesChart::class,
        \App\Filament\Widgets\ProductFunnelTable::class,
        \App\Filament\Widgets\LatestExceptions::class,
    ] as $widget) {
        \Livewire\Livewire::test($widget, ['pageFilters' => $filters])->assertOk();
    }

    \Livewire\Livewire::test(\App\Filament\Widgets\ProductFunnelChart::class, ['pageFilters' => [...$filters, 'product' => Product::first()->id]])
        ->assertOk();

    \Livewire\Livewire::test(\App\Filament\Widgets\ProductFunnelTable::class, ['pageFilters' => $filters])
        ->assertCountTableRecords(Product::count());

    $order = Order::first();
    $this->get(\App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $order]))->assertOk()->assertSee($order->number);
    $this->get(\App\Filament\Resources\Products\ProductResource::getUrl('view', ['record' => Product::first()]))->assertOk()->assertSee('Embudo del producto');
    $this->get('/admin/analytics/'.Analytic::first()->id)->assertOk();
    $this->get('/admin/users/'.User::first()->id)->assertOk();
    report(new RuntimeException('x'));
    $this->get('/admin/exception-logs/'.ExceptionLog::first()->id)->assertOk();
    $this->get('/admin/analytics?activeTab=funnel')->assertOk();
});
