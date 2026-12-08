<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            // Nomor tampilan harian; ID internal (orders.id) tetap menjadi kunci antar layanan.
            $table->unsignedInteger('daily_number')->nullable()->after('id');
            $table->index(['created_at', 'daily_number']);
        });

        // Baris penanda per tanggal agar dua checkout bersamaan tidak memperoleh nomor yang sama.
        Schema::create('daily_order_sequences', function (Blueprint $table): void {
            $table->date('tanggal')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        $this->backfillDailyNumbers();
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_order_sequences');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['created_at', 'daily_number']);
            $table->dropColumn('daily_number');
        });
    }

    /**
     * Isi daily_number untuk pesanan lama berdasarkan urutan created_at per tanggal lokal.
     * Hanya kolom daily_number yang disentuh; ID dan data lain tidak berubah.
     */
    private function backfillDailyNumbers(): void
    {
        $timezone = (string) config('orders.daily_number_timezone', 'Asia/Jakarta');
        $appTimezone = (string) config('app.timezone', 'UTC');
        $counters = [];

        DB::table('orders')
            ->select(['id', 'created_at'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->chunk(500, function ($orders) use (&$counters, $timezone, $appTimezone): void {
                foreach ($orders as $order) {
                    $tanggal = Carbon::parse((string) $order->created_at, $appTimezone)
                        ->timezone($timezone)
                        ->toDateString();
                    $counters[$tanggal] = ($counters[$tanggal] ?? 0) + 1;

                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update(['daily_number' => $counters[$tanggal]]);
                }
            });

        foreach ($counters as $tanggal => $lastNumber) {
            DB::table('daily_order_sequences')->updateOrInsert(
                ['tanggal' => $tanggal],
                ['last_number' => $lastNumber],
            );
        }
    }
};
