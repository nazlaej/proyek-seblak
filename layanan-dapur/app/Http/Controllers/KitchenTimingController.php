<?php

namespace App\Http\Controllers;

use App\Services\KitchenTimingSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KitchenTimingController extends Controller
{
    public function update(Request $request, KitchenTimingSettings $settings): JsonResponse
    {
        abort_unless($request->user()?->role === 'pemilik', 403);

        $validated = $request->validate([
            'batas_waktu_menit' => ['required', 'array'],
            'batas_waktu_menit.menunggu' => ['required', 'integer', 'min:1', 'max:15'],
            'batas_waktu_menit.diterima' => ['present', 'nullable', 'integer', 'min:1', 'max:43200'],
            'batas_waktu_menit.dimasak' => ['present', 'nullable', 'integer', 'min:1', 'max:43200'],
            'batas_waktu_menit.siap' => ['present', 'nullable', 'integer', 'min:1', 'max:43200'],
        ]);

        return response()->json([
            'message' => 'Batas waktu antrean berhasil disimpan.',
            'batas_waktu_menit' => $settings->update($validated['batas_waktu_menit']),
        ]);
    }
}
