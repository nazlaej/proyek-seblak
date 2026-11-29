<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    //
}
<?php

namespace App\Http\Controllers;

use App\Models\AntrianDapur;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['semua', 'menunggu', 'diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'])],
        ]);

        $status = $validated['status'] ?? 'semua';
        $query = AntrianDapur::query();
        if ($status !== 'semua') {
            $query->where('status', $status);
        }

        $jumlahPerStatus = AntrianDapur::query()
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard', [
            'orders' => $query
                ->orderByRaw("CASE WHEN status IN ('menunggu', 'diterima', 'dimasak') THEN 0 ELSE 1 END")
                ->orderBy('created_at')
                ->paginate(30)
                ->withQueryString(),
            'jumlahPerStatus' => $jumlahPerStatus,
            'statusDipilih' => $status,
        ]);
    }
}
