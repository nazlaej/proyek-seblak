<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jurnal_penjualan', function (Blueprint $table): void {
            $table->unsignedBigInteger('order_id')->nullable()->unique();
            // Legacy journals stay unknown until matched to an authoritative order snapshot.
            $table->string('status')->nullable()->index();
            $table->text('alasan_pembatalan')->nullable();
            $table->string('sumber_pesanan')->default('lokal');
            $table->timestamp('status_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jurnal_penjualan', function (Blueprint $table): void {
            $table->dropUnique(['order_id']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'order_id',
                'status',
                'alasan_pembatalan',
                'sumber_pesanan',
                'status_updated_at',
            ]);
        });
    }
};
