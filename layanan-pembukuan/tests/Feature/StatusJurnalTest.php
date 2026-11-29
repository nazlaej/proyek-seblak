<?php

namespace Tests\Feature;

use App\Models\JurnalPenjualan;
use App\Pembukuan\CatatPenjualan;
use App\Pembukuan\ReconcileJournalStatuses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusJurnalTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_event_updates_existing_journal_idempotently_and_retains_cancellation_reason(): void
    {
        $catat = app(CatatPenjualan::class);
        $created = ['event_id' => 'created-abc', 'event' => 'order.created', 'occurred_at' => '2026-11-10T10:00:00+07:00', 'data' => ['id' => 812, 'nama_menu' => 'Seblak', 'jumlah' => 2, 'harga' => 24000, 'total_harga' => 24000, 'status' => 'diterima', 'sumber_pesanan' => 'whatsapp']];
        $status = ['event_id' => 'status-def', 'event' => 'order.status_changed', 'order_created_event_id' => 'created-abc', 'occurred_at' => '2026-11-10T10:05:00+07:00', 'status' => 'dibatalkan', 'alasan_pembatalan' => 'Pelanggan berubah pikiran', 'data' => $created['data'] + ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Pelanggan berubah pikiran']];

        $this->assertTrue($catat($created, 'created-abc'));
        $this->assertFalse($catat($status, 'status-def'));
        $this->assertFalse($catat($status, 'status-def'));
        $this->assertSame(1, JurnalPenjualan::query()->where('order_id', 812)->count());
        $this->assertDatabaseHas('jurnal_penjualan', ['order_id' => 812, 'message_id' => 'created-abc', 'status' => 'dibatalkan', 'alasan_pembatalan' => 'Pelanggan berubah pikiran', 'sumber_pesanan' => 'whatsapp']);
    }

    public function test_status_filter_reads_actual_journal_rows_and_separates_cancelled_from_completed(): void
    {
        JurnalPenjualan::create(['message_id' => 'done-1', 'order_id' => 1, 'nama_menu' => 'Selesai', 'jumlah' => 1, 'harga_satuan' => 10000, 'total' => 10000, 'terjadi_pada' => now(), 'status' => 'selesai', 'sumber_pesanan' => 'lokal', 'status_updated_at' => now()]);
        JurnalPenjualan::create(['message_id' => 'cancel-2', 'order_id' => 2, 'nama_menu' => 'Batal', 'jumlah' => 1, 'harga_satuan' => 9000, 'total' => 9000, 'terjadi_pada' => now(), 'status' => 'dibatalkan', 'alasan_pembatalan' => 'Stok habis', 'sumber_pesanan' => 'gofood', 'status_updated_at' => now()]);

        $this->getJson('/dashboard/jurnal?status=selesai')->assertOk()->assertJsonFragment(['message_id' => 'done-1', 'status' => 'selesai']);
        $this->getJson('/dashboard/jurnal?status=dibatalkan')->assertOk()->assertJsonFragment(['message_id' => 'cancel-2', 'status' => 'dibatalkan', 'alasan_pembatalan' => 'Stok habis']);
        $allRows = $this->getJson('/dashboard/jurnal?status=semua')->assertOk();
        $allRows->assertJsonFragment(['message_id' => 'done-1']);
        $allRows->assertJsonFragment(['message_id' => 'cancel-2']);
    }

    public function test_status_event_before_created_event_keeps_status_reason_and_single_journal_row(): void
    {
        $catat = app(CatatPenjualan::class);
        $data = ['id' => 813, 'nama_menu' => 'Seblak', 'jumlah' => 2, 'harga' => 24000, 'total_harga' => 24000, 'sumber_pesanan' => 'whatsapp'];
        $status = [
            'event_id' => 'status-first',
            'event' => 'order.status_changed',
            'order_created_event_id' => 'created-later',
            'occurred_at' => '2026-11-10T10:05:00+07:00',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Pelanggan membatalkan',
            'data' => $data + ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Pelanggan membatalkan'],
        ];
        $created = [
            'event_id' => 'created-later',
            'event' => 'order.created',
            'occurred_at' => '2026-11-10T10:00:00+07:00',
            'data' => $data + ['status' => 'diterima'],
        ];

        $this->assertTrue($catat($status, 'status-first'));
        $this->assertFalse($catat($created, 'created-later'));
        $this->assertFalse($catat($status, 'status-first'));

        $this->assertSame(1, JurnalPenjualan::query()->where('order_id', 813)->count());
        $this->assertDatabaseHas('jurnal_penjualan', [
            'order_id' => 813,
            'message_id' => 'created-later',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Pelanggan membatalkan',
            'sumber_pesanan' => 'whatsapp',
        ]);
    }

    public function test_reconciliation_dry_run_and_apply_update_existing_rows_without_duplicates(): void
    {
        JurnalPenjualan::create([
            'message_id' => 'reconcile-event-501',
            'nama_menu' => 'Ceker',
            'jumlah' => 2,
            'harga_satuan' => 12000,
            'total' => 24000,
            'terjadi_pada' => '2026-11-01T10:00:00Z',
        ]);
        $snapshot = [[
            'order_id' => 501,
            'order_created_event_id' => 'reconcile-event-501',
            'status' => 'selesai',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'gofood',
            'status_updated_at' => '2026-11-02T10:00:00+07:00',
        ]];
        $reconciler = app(ReconcileJournalStatuses::class);

        $dryRun = $reconciler->reconcile($snapshot, false);
        $this->assertSame(1, $dryRun['updated']);
        $this->assertDatabaseHas('jurnal_penjualan', ['message_id' => 'reconcile-event-501', 'status' => null]);

        $applied = $reconciler->reconcile($snapshot, true);
        $this->assertSame(1, $applied['updated']);
        $this->assertDatabaseHas('jurnal_penjualan', [
            'order_id' => 501,
            'message_id' => 'reconcile-event-501',
            'status' => 'selesai',
            'sumber_pesanan' => 'gofood',
        ]);
        $this->assertSame(1, $reconciler->reconcile($snapshot, true)['unchanged']);
        $this->assertSame(1, JurnalPenjualan::query()->where('message_id', 'reconcile-event-501')->count());

        $missing = $reconciler->reconcile([[
            'order_id' => 502,
            'order_created_event_id' => 'not-in-journal',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'lokal',
            'status_updated_at' => '2026-11-02T10:00:00Z',
        ]], true);
        $this->assertSame(1, $missing['journal_missing']);
        $this->assertSame(0, JurnalPenjualan::query()->where('message_id', 'not-in-journal')->count());
    }

    public function test_reconciliation_apply_twice_with_fractional_snapshot_timestamp_is_unchanged_without_duplicates(): void
    {
        JurnalPenjualan::create([
            'message_id' => 'reconcile-event-microseconds-e2e',
            'order_id' => 990000003,
            'nama_menu' => 'Ceker',
            'jumlah' => 1,
            'harga_satuan' => 12000,
            'total' => 12000,
            'terjadi_pada' => '2026-11-01T10:00:00Z',
            'status' => null,
            'sumber_pesanan' => 'lokal',
        ]);
        $snapshot = [[
            'order_id' => 990000003,
            'order_created_event_id' => 'reconcile-event-microseconds-e2e',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Tes presisi waktu',
            'sumber_pesanan' => 'whatsapp',
            'status_updated_at' => '2026-11-02T10:00:00.930795Z',
        ]];
        $reconciler = app(ReconcileJournalStatuses::class);

        $firstApply = $reconciler->reconcile($snapshot, true);
        $this->assertSame(1, $firstApply['updated']);

        $secondApply = $reconciler->reconcile($snapshot, true);
        $this->assertSame(0, $secondApply['updated']);
        $this->assertSame(1, $secondApply['unchanged']);
        $this->assertSame(1, JurnalPenjualan::query()->where('order_id', 990000003)->count());
        $this->assertDatabaseHas('jurnal_penjualan', [
            'order_id' => 990000003,
            'message_id' => 'reconcile-event-microseconds-e2e',
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Tes presisi waktu',
            'sumber_pesanan' => 'whatsapp',
            'status_updated_at' => '2026-11-02 10:00:00',
        ]);
    }

    public function test_reconciliation_advances_status_timestamp_to_prevent_stale_event_regression(): void
    {
        JurnalPenjualan::create([
            'message_id' => 'reconcile-event-601',
            'order_id' => 601,
            'nama_menu' => 'Ceker',
            'jumlah' => 1,
            'harga_satuan' => 12000,
            'total' => 12000,
            'terjadi_pada' => '2026-11-01T10:00:00Z',
            'status' => 'selesai',
            'sumber_pesanan' => 'lokal',
            'status_updated_at' => '2026-11-02T02:00:00Z',
        ]);
        $snapshot = [[
            'order_id' => 601,
            'order_created_event_id' => 'reconcile-event-601',
            'status' => 'selesai',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'lokal',
            'status_updated_at' => '2026-11-02T03:00:00Z',
        ]];

        $result = app(ReconcileJournalStatuses::class)->reconcile($snapshot, true);

        $this->assertSame(1, $result['updated']);
        $this->assertSame('2026-11-02 03:00:00', JurnalPenjualan::query()->where('order_id', 601)->sole()->status_updated_at->format('Y-m-d H:i:s'));
    }
}
