<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class KitchenTimingSettings
{
    private const STORAGE_PATH = 'kitchen-timing.json';

    private const STATUSES = ['menunggu', 'diterima', 'dimasak', 'siap'];

    /** @return array<string, ?int> */
    public function all(): array
    {
        $defaults = array_fill_keys(self::STATUSES, null);
        $defaults['menunggu'] = 15;
        $disk = Storage::disk('local');

        if (! $disk->exists(self::STORAGE_PATH)) {
            return $defaults;
        }

        $settings = json_decode($disk->get(self::STORAGE_PATH), true);
        if (! is_array($settings)) {
            return $defaults;
        }

        foreach (self::STATUSES as $status) {
            $minutes = $settings[$status] ?? ($status === 'menunggu' ? 15 : null);
            $maximum = $status === 'menunggu' ? 15 : 43200;
            $defaults[$status] = is_numeric($minutes) && (int) $minutes >= 1
                ? min((int) $minutes, $maximum)
                : ($status === 'menunggu' ? 15 : null);
        }

        return $defaults;
    }

    /** @param array<string, int|null> $settings
     * @return array<string, ?int>
     */
    public function update(array $settings): array
    {
        $normalized = [];

        foreach (self::STATUSES as $status) {
            $minutes = $settings[$status] ?? null;
            $normalized[$status] = $minutes === null ? null : (int) $minutes;
        }

        Storage::disk('local')->put(
            self::STORAGE_PATH,
            json_encode($normalized, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
        );

        return $normalized;
    }
}
