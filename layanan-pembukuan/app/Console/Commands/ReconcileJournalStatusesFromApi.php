<?php

namespace App\Console\Commands;

use App\Exceptions\OrderSnapshotApiException;
use App\Pembukuan\PesanTidakValid;
use App\Pembukuan\ReconcileJournalStatuses as Reconciler;
use App\Services\OrderStatusSnapshotApiClient;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use PDOException;
use Throwable;

class ReconcileJournalStatusesFromApi extends Command
{
    protected $signature = 'pembukuan:rekonsiliasi-status-api {--apply : Terapkan perubahan; tanpa opsi ini hanya dry-run}';

    protected $description = 'Mengambil snapshot lengkap dari API internal Layanan Pesanan dan merekonsiliasi jurnal';

    public function handle(OrderStatusSnapshotApiClient $snapshotClient, Reconciler $reconciler): int
    {
        try {
            $snapshot = $snapshotClient->fetchAll();
        } catch (OrderSnapshotApiException $exception) {
            $this->reportSnapshotFailure($exception);

            return self::FAILURE;
        }

        $this->line(sprintf(
            'Snapshot API tervalidasi: %d halaman, %d record.',
            $snapshotClient->pagesFetched(),
            count($snapshot['orders']),
        ));

        try {
            $result = $reconciler->reconcile($snapshot['orders'], (bool) $this->option('apply'));
        } catch (PesanTidakValid $exception) {
            $this->logSafely('warning', 'Snapshot ditolak saat validasi rekonsiliasi.', [
                'stage' => 'reconciliation.validation',
                'exception_type' => $exception::class,
            ]);
            $this->error('Tahap reconciliation.validation gagal: '.$exception->getMessage());

            return self::FAILURE;
        } catch (Throwable $exception) {
            $isDatabaseFailure = $exception instanceof QueryException || $exception instanceof PDOException;
            $stage = $isDatabaseFailure ? 'reconciliation.database' : 'reconciliation.unexpected';
            $this->logSafely('error', 'Rekonsiliasi snapshot gagal.', [
                'stage' => $stage,
                'exception_type' => $exception::class,
                'error_code' => (string) $exception->getCode(),
            ]);
            $this->error(sprintf(
                'Tahap %s gagal (%s, code=%s). Pesan exception tidak ditampilkan.',
                $stage,
                $exception::class,
                (string) $exception->getCode(),
            ));

            return self::FAILURE;
        }

        $this->table(['Hasil', 'Jumlah'], collect($result)->map(fn (int $count, string $key) => [$key, $count])->values()->all());
        $this->info($this->option('apply')
            ? 'Rekonsiliasi API diterapkan.'
            : 'Dry-run API selesai; database tidak diubah. Tambahkan --apply setelah meninjau hasil.');

        return self::SUCCESS;
    }

    private function reportSnapshotFailure(OrderSnapshotApiException $exception): void
    {
        $previous = $exception->getPrevious();
        $context = [
            'stage' => $exception->stage,
            'exception_type' => $exception::class,
        ];

        if ($exception->httpStatus !== null) {
            $context['http_status'] = $exception->httpStatus;
        }

        if ($previous !== null) {
            $context['previous_exception_type'] = $previous::class;
        }

        $this->logSafely('warning', 'Pengambilan snapshot API gagal.', $context);

        $diagnostic = 'Tahap '.$exception->stage.' gagal: '.$exception->getMessage();
        if ($exception->httpStatus !== null) {
            $diagnostic .= ' (HTTP '.$exception->httpStatus.')';
        }
        if ($previous !== null) {
            $diagnostic .= ' ['.$previous::class.']';
        }

        $this->error($diagnostic);
    }

    /** @param array<string, int|string> $context */
    private function logSafely(string $level, string $message, array $context): void
    {
        try {
            Log::log($level, $message, $context);
        } catch (Throwable) {
        }
    }
}
