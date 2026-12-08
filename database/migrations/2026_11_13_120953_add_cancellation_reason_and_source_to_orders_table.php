<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->text('alasan_pembatalan')->nullable();
            $table->string('sumber_pesanan')->default('lokal')->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['sumber_pesanan']);
            $table->dropColumn(['alasan_pembatalan', 'sumber_pesanan']);
        });
    }
};
