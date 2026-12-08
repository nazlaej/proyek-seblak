<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MenuManagementController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Menu::query()
                ->orderBy('kode')
                ->get()
                ->map(fn (Menu $menu): array => $this->menuData($menu)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedData($request, true);
        $photo = $validated['foto'];
        unset($validated['foto']);
        $photoPath = $photo->storePublicly('menu-produk', 'public');
        if (! is_string($photoPath)) {
            abort(500, 'Foto menu gagal disimpan.');
        }

        try {
            $menu = Menu::query()->create([
                ...$validated,
                'kode' => 'MNU'.Str::upper((string) Str::ulid()),
                'satuan' => 'item',
                'tersedia' => true,
                'foto_path' => $photoPath,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($photoPath);

            throw $exception;
        }

        return response()->json([
            'message' => 'Menu berhasil disimpan.',
            'data' => $this->menuData($menu),
        ], 201);
    }

    public function update(Request $request, Menu $menu): JsonResponse
    {
        $validated = $this->validatedData($request);
        $photo = $validated['foto'] ?? null;
        unset($validated['foto']);
        // Replaced files stay available because order items retain their photo URLs.
        $newPhotoPath = $photo?->storePublicly('menu-produk', 'public');
        if ($photo !== null && ! is_string($newPhotoPath)) {
            abort(500, 'Foto menu gagal disimpan.');
        }

        $menu->fill($validated);
        if ($newPhotoPath !== null) {
            $menu->foto_path = $newPhotoPath;
        }

        try {
            $menu->save();
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Menu berhasil diperbarui.',
            'data' => $this->menuData($menu->refresh()),
        ]);
    }

    public function destroy(Menu $menu): JsonResponse
    {
        $menu->update(['tersedia' => false]);

        return response()->json([
            'message' => 'Menu dinonaktifkan agar riwayat transaksi tetap utuh.',
            'data' => $this->menuData($menu->refresh()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, bool $creating = false): array
    {
        $validated = $request->validate([
            'nama_menu' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kategori' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'stok' => ['required', 'integer', 'min:0'],
            'foto' => [
                $creating ? 'required' : 'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'tersedia' => ['sometimes', 'boolean'],
        ]);

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function menuData(Menu $menu): array
    {
        $data = $menu->toArray();
        $data['foto_url'] = $menu->foto_path === null
            ? null
            : url('/storage/'.ltrim($menu->foto_path, '/'));
        unset($data['foto_path']);

        return $data;
    }
}
