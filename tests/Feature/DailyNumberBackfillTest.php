<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DailyNumberBackfillTest extends TestCase
{
    /**
     * Jalankan migration pada database SQLite sementara yang sudah berisi
     * pesanan lama, lalu pastikan backfill memakai tanggal lokal Asia/Jakarta.
     */
    public function test_backfill_memberi_nomor_urut_per_tanggal_lokal(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.backfill_check' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);
        DB::purge('backfill_check');
        DB::setDefaultConnection('backfill_check');

        try {
            Schema::create('orders', function (Blueprint $table): void {
                $table->id();
                $table->timestamp('created_at')->nullable();
            });

            // created_at disimpan UTC; tanggal bisnis dihitung di Asia/Jakarta (UTC+7).
            $orders = [
                1 => '2026-12-06 03:00:00', // 06 Des 10:00 WIB
                2 => '2026-12-06 13:00:00', // 06 Des 20:00 WIB
                3 => '2026-12-06 17:30:00', // 07 Des 00:30 WIB (tanggal UTC masih 06 Des)
                4 => '2026-12-07 02:00:00', // 07 Des 09:00 WIB
                5 => '2026-12-07 16:59:59', // 07 Des 23:59 WIB
                6 => '2026-12-07 17:00:00', // 08 Des 00:00 WIB
            ];
            foreach ($orders as $id => $createdAt) {
                DB::table('orders')->insert(['id' => $id, 'created_at' => $createdAt]);
            }

            $migration = require database_path('migrations/2026_12_07_000001_add_daily_number_to_orders_table.php');
            $migration->up();

            $this->assertSame(
                [1 => 1, 2 => 2, 3 => 1, 4 => 2, 5 => 3, 6 => 1],
                DB::table('orders')->orderBy('id')->pluck('daily_number', 'id')->all(),
            );
            $this->assertSame(
                ['2026-12-06' => 2, '2026-12-07' => 3, '2026-12-08' => 1],
                DB::table('daily_order_sequences')->orderBy('tanggal')->pluck('last_number', 'tanggal')->all(),
            );
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('backfill_check');
        }
    }
}
