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
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedTinyInteger('level_pedas')->default(0);
            $table->decimal('biaya_pedas', 12, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->text('foto_menu_url')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['level_pedas', 'biaya_pedas', 'catatan', 'foto_menu_url']);
        });
    }
};
