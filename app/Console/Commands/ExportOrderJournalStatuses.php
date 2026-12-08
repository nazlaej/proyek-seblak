<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OutboxMessage;
use Illuminate\Console\Command;
use RuntimeException;

class ExportOrderJournalStatuses extends Command
{
    protected $signature = 'orders:export-journal-statuses {--output= : Output JSON file path} {--force : Replace an existing output file}';

    protected $description = 'Ekspor snapshot status pesanan untuk rekonsiliasi jurnal Pembukuan';

    public function handle(): int
    {
        $output = $this->option('output');
        if (! is_string($output) || trim($output) === '') {
            $this->error('Tentukan --output dengan path file privat yang aman.');

            return self::FAILURE;
        }

        $path = str_starts_with($output, DIRECTORY_SEPARATOR) ? $output : base_path($output);
        if (file_exists($path) && ! $this->option('force')) {
            $this->error('File output sudah ada. Gunakan --force hanya jika memang ingin menggantinya.');

            return self::FAILURE;
        }

        $directory = dirname($path);
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            $this->error('Folder output tidak dapat dibuat.');

            return self::FAILURE;
        }

        $createdEvents = OutboxMessage::query()
            ->where('aggregate_type', 'order')
            ->where('event_name', 'order.created')
            ->get(['aggregate_id', 'event_id'])
            ->keyBy('aggregate_id');

        $orders = Order::query()->orderBy('id')->get([
            'id', 'status', 'alasan_pembatalan', 'sumber_pesanan', 'updated_at',
        ])->map(function (Order $order) use ($createdEvents): array {
            return [
                'order_id' => $order->id,
                'order_created_event_id' => $createdEvents->get((string) $order->id)?->event_id,
                'status' => $order->status,
                'alasan_pembatalan' => $order->alasan_pembatalan,
                'sumber_pesanan' => $order->sumber_pesanan,
                'status_updated_at' => $order->updated_at?->toISOString(),
            ];
        })->all();

        $snapshot = json_encode([
            'schema_version' => 1,
            'exported_at' => now()->toISOString(),
            'orders' => $orders,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $temporaryPath = $path.'.'.bin2hex(random_bytes(6)).'.tmp';
        try {
            if (file_put_contents($temporaryPath, $snapshot, LOCK_EX) === false) {
                throw new RuntimeException('File snapshot tidak dapat ditulis.');
            }
            chmod($temporaryPath, 0600);
            if (! rename($temporaryPath, $path)) {
                throw new RuntimeException('Snapshot tidak dapat dipindahkan ke path output.');
            }
        } catch (RuntimeException $exception) {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        chmod($path, 0600);
        $this->info(count($orders).' status pesanan diekspor ke '.$path);

        return self::SUCCESS;
    }
}
