<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Support\Facades\Log;

class OrderTextParser
{
    /**
     * Ubah teks pesanan menjadi item: tiap baris "<jumlah> <nama menu atau kode>".
     * Contoh: "2 Seblak Original" atau "1x MIN009".
     *
     * @return array<int, array{kode_menu: string, jumlah: int}>
     */
    public function parse(string $body): array
    {
        $menus = Menu::query()->where('tersedia', true)->get();
        $items = [];

        foreach (preg_split('/[\r\n,;]+/', $body) ?: [] as $line) {
            $line = trim((string) preg_replace('/\s+/u', ' ', $line));
            if ($line === '' || ! preg_match('/^(\d{1,3})\s*[xX]?\s+(.+)$/u', $line, $match)) {
                continue;
            }

            $nama = mb_strtolower(trim($match[2]));
            $menu = $menus->first(
                fn (Menu $menu): bool => mb_strtolower((string) $menu->kode) === $nama
                    || mb_strtolower((string) $menu->nama_menu) === $nama,
            );

            if ($menu === null) {
                Log::warning('Menu WhatsApp tidak dikenal', ['teks' => $match[2]]);

                return [];
            }

            $items[] = ['kode_menu' => $menu->kode, 'jumlah' => (int) $match[1]];
        }

        return $items;
    }
}
