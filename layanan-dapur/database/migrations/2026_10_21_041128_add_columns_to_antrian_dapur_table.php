<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('antrian_dapur', 'order_id')) {
            Schema::table('antrian_dapur', function (Blueprint $table): void {
                $table->integer('order_id');
            });
        }

        if (! Schema::hasColumn('antrian_dapur', 'nama_pelanggan')) {
            Schema::table('antrian_dapur', function (Blueprint $table): void {
                $table->string('nama_pelanggan');
            });
        }

        if (! Schema::hasColumn('antrian_dapur', 'detail_item')) {
            Schema::table('antrian_dapur', function (Blueprint $table): void {
                $table->json('detail_item');
            });
        }

        if (! Schema::hasColumn('antrian_dapur', 'status')) {
            Schema::table('antrian_dapur', function (Blueprint $table): void {
                $table->string('status')->default('menunggu');
            });
        }
    }

    public function down(): void
    {
        // Migration baseline juga membuat kolom ini; rollback tidak boleh menghapusnya.
    }
};
