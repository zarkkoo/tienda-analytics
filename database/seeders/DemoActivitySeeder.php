<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Analytic;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Simula 30 días de actividad (sesiones que recorren el embudo
 * impresión → clic → vista → carrito → checkout → compra) para que
 * el panel de analíticas tenga datos desde el primer momento.
 */
class DemoActivitySeeder extends Seeder
{
    private array $rows = [];

    public function run(): void
    {
        $customers = User::factory(25)->create();
        $products = Product::all();
        $searchTerms = ['auriculares', 'yoga', 'lámpara', 'puzzle', 'camiseta', 'café', 'libro', 'mochila', 'reloj', 'teclado'];

        for ($daysAgo = 30; $daysAgo >= 0; $daysAgo--) {
            $sessions = random_int(25, 60);

            for ($s = 0; $s < $sessions; $s++) {
                $at = Carbon::now()->subDays($daysAgo)->setTime(random_int(8, 23), random_int(0, 59), random_int(0, 59));
                if ($at->isFuture()) {
                    $at = Carbon::now()->subMinutes(random_int(5, 300));
                }
                $user = random_int(1, 100) <= 60 ? $customers->random() : null;
                $sessionId = Str::random(40);
                $base = ['user_id' => $user?->id, 'session_id' => $sessionId];

                if (random_int(1, 100) <= 30) {
                    $this->row(Analytic::SEARCH, $at, $base, meta: ['term' => $searchTerms[array_rand($searchTerms)], 'results' => random_int(0, 8)]);
                }

                // Impresiones en el listado
                $seen = $products->random(random_int(6, 12));
                foreach ($seen->values() as $pos => $p) {
                    $this->row(Analytic::PRODUCT_IMPRESSION, $at, $base, $p, meta: ['list' => 'catalog', 'position' => $pos + 1]);
                }

                $basket = [];
                foreach ($seen as $p) {
                    // Los destacados y mejor valorados convierten algo mejor
                    $boost = ($p->is_featured ? 6 : 0) + (int) (($p->rating - 3) * 3);
                    if (random_int(1, 100) > 14 + $boost) {
                        continue;
                    }
                    $t = $at->copy()->addSeconds(random_int(5, 120));
                    $this->row(Analytic::PRODUCT_CLICK, $t, $base, $p);
                    $this->row(Analytic::PRODUCT_VIEW, $t, $base, $p, value: $p->price);

                    if ($user && $p->stock > 0 && random_int(1, 100) <= 28 + $boost) {
                        $qty = random_int(1, 3) === 1 ? 2 : 1;
                        $this->row(Analytic::CART_ADD, $t->copy()->addSeconds(30), $base, $p, value: $p->price * $qty, meta: ['quantity' => $qty]);
                        $basket[] = [$p, $qty];
                    }
                }

                if (! $basket || random_int(1, 100) > 55) {
                    continue;
                }

                $t = $at->copy()->addMinutes(random_int(2, 10));
                foreach ($basket as [$p, $qty]) {
                    $this->row(Analytic::CHECKOUT_START, $t, $base, $p, value: $p->price * $qty, meta: ['quantity' => $qty]);
                }

                if (random_int(1, 100) > 72) {
                    continue; // abandono en el checkout
                }

                $order = $this->createOrder($user, $basket, $t->copy()->addMinute(), $daysAgo);
                $this->row(Analytic::ORDER_PLACED, $order->created_at, $base, order: $order, value: (float) $order->total, meta: ['items' => count($basket)]);
                foreach ($basket as [$p, $qty]) {
                    $this->row(Analytic::PURCHASE, $order->created_at, $base, $p, $order, $p->price * $qty, ['quantity' => $qty]);
                }
            }

            $this->flush();
        }

        $this->flush();
    }

    private function createOrder(User $user, array $basket, Carbon $at, int $daysAgo): Order
    {
        $status = match (true) {
            random_int(1, 100) <= 5 => OrderStatus::Cancelled,
            $daysAgo >= 7 => OrderStatus::Delivered,
            $daysAgo >= 3 => OrderStatus::Shipped,
            $daysAgo >= 1 => OrderStatus::Processing,
            default => OrderStatus::Paid,
        };

        $order = Order::withoutEvents(fn () => Order::create([
            'user_id' => $user->id,
            'number' => 'PED-'.$at->format('ymd').'-'.Str::upper(Str::random(5)),
            'status' => $status,
            'total' => collect($basket)->sum(fn ($b) => $b[0]->price * $b[1]),
            'shipping_name' => $user->name,
            'shipping_address' => fake()->streetAddress(),
            'shipping_city' => fake()->randomElement(['Madrid', 'Barcelona', 'Valencia', 'Sevilla', 'Bilbao', 'Zaragoza']),
            'shipping_postal_code' => (string) random_int(10000, 52999),
            'tracking_number' => in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered]) ? 'ES'.random_int(100000000, 999999999) : null,
            'shipped_at' => in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered]) ? $at->copy()->addDay() : null,
            'delivered_at' => $status === OrderStatus::Delivered ? $at->copy()->addDays(3) : null,
            'created_at' => $at,
            'updated_at' => $at,
        ]));

        foreach ($basket as [$p, $qty]) {
            $order->items()->create([
                'product_id' => $p->id,
                'product_name' => $p->name,
                'unit_price' => $p->price,
                'quantity' => $qty,
                'subtotal' => $p->price * $qty,
            ]);
        }

        return $order;
    }

    private function row(string $key, Carbon $at, array $base, ?Product $product = null, ?Order $order = null, ?float $value = null, array $meta = []): void
    {
        $this->rows[] = $base + [
            'key' => $key,
            'product_id' => $product?->id,
            'order_id' => $order?->id,
            'value' => $value,
            'meta' => $meta ? json_encode($meta) : null,
            'url' => null,
            'referrer' => null,
            'ip' => '127.0.0.1',
            'user_agent' => 'DemoActivitySeeder',
            'created_at' => $at,
        ];
    }

    private function flush(): void
    {
        foreach (array_chunk($this->rows, 500) as $chunk) {
            DB::table('analytics')->insert($chunk);
        }
        $this->rows = [];
    }
}
