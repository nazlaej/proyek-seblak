<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_item_toppings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topping_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama_snapshot');
            $table->unsignedInteger('jumlah');
            $table->decimal('harga_satuan_snapshot', 12, 2);
            $table->decimal('subtotal_snapshot', 12, 2);
            $table->boolean('stok_dikurangi')->default(false);
            $table->timestamps();
            $table->index(['order_item_id', 'topping_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_item_toppings');
    }
};
