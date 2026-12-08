<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedTinyInteger('level_pedas')->nullable();
            $table->text('catatan_pesanan')->nullable();
            $table->string('status_pembayaran')->nullable()->index();
        });

        Schema::create('payment_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('status_sebelum')->nullable();
            $table->string('status_sesudah');
            $table->unsignedBigInteger('nominal_dikonfirmasi')->nullable();
            $table->unsignedBigInteger('aktor_id')->nullable();
            $table->string('aktor_nama')->nullable();
            $table->text('hasil_pemeriksaan')->nullable();
            $table->timestamp('terjadi_pada');
            $table->timestamps();
            $table->index(['order_id', 'terjadi_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_status_histories');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['status_pembayaran']);
            $table->dropColumn(['level_pedas', 'catatan_pesanan', 'status_pembayaran']);
        });
    }
};
