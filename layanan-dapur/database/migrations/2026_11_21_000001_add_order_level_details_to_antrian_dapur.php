<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('antrian_dapur', function (Blueprint $table): void {
            $table->unsignedTinyInteger('level_pedas')->nullable();
            $table->text('catatan_pesanan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('antrian_dapur', function (Blueprint $table): void {
            $table->dropColumn(['level_pedas', 'catatan_pesanan']);
        });
    }
};
