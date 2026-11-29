<?php

namespace App\Pembukuan;

use App\Models\JurnalPenjualan;
use Illuminate\Support\Carbon;

class CatatPenjualan
{
    private const FIELD_WAJIB = ['id', 'nama_menu', 'jumlah', 'harga'];

    /**
     * Apply an order-created or order-status event to one journal row.
     *
     * @return bool Whether this call created the journal row
     */
    public function __invoke(array $event, string $messageId): bool
    {
        $data = $event['data'] ?? null;
        if (! is_array($data)) {
            throw new PesanTidakValid('Pesan tidak memiliki data pesanan.');
        }

        foreach (self::FIELD_WAJIB as $field) {
            if (! array_key_exists($field, $data)) {
                throw new PesanTidakValid("Field {$field} tidak ada.");
            }
        }

        $eventName = $event['event'] ?? 'order.created';
        if (! in_array($eventName, ['order.created', 'order.status_changed'], true)) {
            throw new PesanTidakValid('Jenis event pesanan tidak didukung.');
        }

        $orderId = (int) $data['id'];
        $createdEventId = $event['order_created_event_id'] ?? null;
        $eventId = $event['event_id'] ?? null;
        $journalMessageId = $messageId !== ''
            ? $messageId
            : (is_string($eventId) && $eventId !== '' ? $eventId : 'order-'.$orderId);
        $createdMessageId = is_string($createdEventId) && $createdEventId !== ''
            ? $createdEventId
            : $journalMessageId;

        $jumlah = (int) $data['jumlah'];
        $total = (int) round((float) ($data['total_harga'] ?? $data['harga']));
        $occurredAt = Carbon::parse($event['occurred_at'] ?? now()->toISOString())->utc();
        $sumberPesanan = (string) ($data['sumber_pesanan'] ?? 'lokal');
        $status = $eventName === 'order.status_changed'
            ? ($event['status'] ?? $data['status'] ?? null)
            : ($data['status'] ?? 'diterima');
        if (! in_array($status, ['diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'], true)) {
            throw new PesanTidakValid('Status pesanan pada event tidak valid.');
        }

        $alasanPembatalan = $event['alasan_pembatalan'] ?? $data['alasan_pembatalan'] ?? null;
        if ($eventName === 'order.status_changed' && $status === 'dibatalkan'
            && (! is_string($alasanPembatalan) || trim($alasanPembatalan) === '')) {
            throw new PesanTidakValid('Event pembatalan tidak memiliki alasan pembatalan.');
        }
        if ($status !== 'dibatalkan') {
            $alasanPembatalan = null;
        }

        $journal = $this->findJournal($orderId, $createdMessageId);
        $created = false;

        if (! $journal) {
            $journal = JurnalPenjualan::query()->create([
                'message_id' => $eventName === 'order.status_changed' ? $createdMessageId : $journalMessageId,
                'order_id' => $orderId,
                'nama_menu' => $data['nama_menu'],
                'jumlah' => $jumlah,
                'total' => $total,
                'terjadi_pada' => $occurredAt,
                'status' => $status,
                'alasan_pembatalan' => $alasanPembatalan,
                'sumber_pesanan' => $sumberPesanan,
                'status_updated_at' => $occurredAt,
            ]);
            $created = true;
        } else {
            if ($journal->order_id === null) {
                $journal->order_id = $orderId;
            }

            if ($eventName === 'order.status_changed'
                && ($journal->status_updated_at === null || $occurredAt->greaterThanOrEqualTo($journal->status_updated_at))) {
                $journal->status = $status;
                $journal->alasan_pembatalan = $alasanPembatalan;
                $journal->status_updated_at = $occurredAt;
            }

            $journal->sumber_pesanan = $sumberPesanan;
            $journal->save();
        }

        return $created;
    }

    private function findJournal(int $orderId, string $messageId): ?JurnalPenjualan
    {
        return JurnalPenjualan::query()
            ->where('order_id', $orderId)
            ->first()
            ?? JurnalPenjualan::query()->where('message_id', $messageId)->first()
            ?? JurnalPenjualan::query()->where('message_id', 'order-'.$orderId)->first();
    }
}
