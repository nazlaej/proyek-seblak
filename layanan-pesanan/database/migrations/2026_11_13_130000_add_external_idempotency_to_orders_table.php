<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('external_order_id', 128)->nullable();
            $table->char('external_payload_hash', 64)->nullable();
            $table->unique(['sumber_pesanan', 'external_order_id'], 'orders_source_external_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique('orders_source_external_id_unique');
            $table->dropColumn(['external_order_id', 'external_payload_hash']);
        });
    }
};
