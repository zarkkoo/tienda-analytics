<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics', function (Blueprint $table) {
            $table->id();
            $table->string('key');                        // p.ej. product.view, cart.add, order.placed
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_id')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('value', 10, 2)->nullable();  // importe asociado, si aplica
            $table->json('meta')->nullable();             // búsqueda, filtros, cantidad, posición...
            $table->string('url', 2048)->nullable();
            $table->string('referrer', 2048)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['key', 'created_at']);
            $table->index(['product_id', 'key']);
            $table->index('session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics');
    }
};
