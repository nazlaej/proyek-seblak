<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Topping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ToppingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Topping::query()
                ->where('aktif', true)
                ->orderBy('nama')
                ->get(['id', 'nama', 'harga', 'pakai_stok', 'stok']),
        ]);
    }

    public function manage(): JsonResponse
    {
        return response()->json(['data' => Topping::query()->orderBy('nama')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedData($request);
        $topping = Topping::query()->create($validated);

        return response()->json(['data' => $topping], 201);
    }

    public function update(Request $request, Topping $topping): JsonResponse
    {
        $topping->update($this->validatedData($request, $topping));

        return response()->json(['data' => $topping->refresh()]);
    }

    /** @return array{nama: string, harga: numeric-string|int|float, aktif: bool, pakai_stok: bool, stok: ?int} */
    private function validatedData(Request $request, ?Topping $topping = null): array
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', 'unique:toppings,nama'.($topping ? ','.$topping->id : '')],
            'harga' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'aktif' => ['required', 'boolean'],
            'pakai_stok' => ['required', 'boolean'],
            'stok' => ['nullable', 'integer', 'min:0', 'required_if:pakai_stok,true'],
        ]);

        if (! $validated['pakai_stok']) {
            $validated['stok'] = null;
        } elseif (! isset($validated['stok'])) {
            throw ValidationException::withMessages(['stok' => ['Stok wajib diisi jika topping memakai persediaan.']]);
        }

        return $validated;
    }
}
