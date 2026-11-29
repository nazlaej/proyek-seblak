<?php

namespace App\Http\Controllers;

use App\Models\JurnalPenjualan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Dashboard baca-saja untuk layanan pembukuan: menampilkan jurnal penjualan
 * yang dicatat oleh consumer RabbitMQ (pembukuan:konsumsi).
 */
class DashboardController extends Controller
{
    public function index()
    {
        return view('dashboard');
    }

    public function jurnal(Request $request): array
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['semua', 'selesai', 'dibatalkan'])],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);
        $applyDateRange = static function ($query) use ($validated): void {
            if (isset($validated['dari'])) {
                $query->whereDate('terjadi_pada', '>=', $validated['dari']);
            }
            if (isset($validated['sampai'])) {
                $query->whereDate('terjadi_pada', '<=', $validated['sampai']);
            }
        };

        $query = JurnalPenjualan::query();
        $applyDateRange($query);
        $query->orderByDesc('terjadi_pada')->orderByDesc('id');

        if (in_array($validated['status'] ?? null, ['selesai', 'dibatalkan'], true)) {
            $query->where('status', $validated['status']);
        }

        $summaryQuery = JurnalPenjualan::query();
        $applyDateRange($summaryQuery);

        return [
            'baris' => $query->limit(200)->get(),
            'jumlah_transaksi' => (clone $summaryQuery)->count(),
            'total_omzet' => (int) (clone $summaryQuery)->sum('total'),
            'total_unit' => (int) (clone $summaryQuery)->sum('jumlah'),
            'produk_unik' => (int) (clone $summaryQuery)->distinct('nama_menu')->count('nama_menu'),
            'batas_baris' => 200,
        ];
    }
}
