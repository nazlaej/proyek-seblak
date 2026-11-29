<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OutboxMessage;
use App\Services\OrderJournalStatusSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class OrderJournalStatusSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_reads_first_and_next_pages_in_order(): void
    {
        $firstOrder = $this->createOrder('Pelanggan pertama');
        $secondOrder = $this->createOrder('Pelanggan kedua');

        $firstPage = app(OrderJournalStatusSnapshot::class)->getPage(limit: 1);
        $secondPage = app(OrderJournalStatusSnapshot::class)->getPage(
            afterOrderId: $firstPage['pagination']['next_cursor'],
            limit: 1,
        );

        $this->assertSame([$firstOrder->id], array_column($firstPage['orders'], 'order_id'));
        $this->assertSame(1, $firstPage['pagination']['next_cursor']);
        $this->assertTrue($firstPage['pagination']['has_more']);
        $this->assertSame([$secondOrder->id], array_column($secondPage['orders'], 'order_id'));
        $this->assertNull($secondPage['pagination']['next_cursor']);
        $this->assertFalse($secondPage['pagination']['has_more']);
    }

    public function test_returns_empty_orders_and_empty_pagination_metadata(): void
    {
        $snapshot = app(OrderJournalStatusSnapshot::class)->getPage();

        $this->assertSame([], $snapshot['orders']);
        $this->assertSame([
            'limit' => 100,
            'next_cursor' => null,
            'has_more' => false,
        ], $snapshot['pagination']);
    }

    public function test_accepts_minimum_limit_of_one(): void
    {
        $order = $this->createOrder();

        $snapshot = app(OrderJournalStatusSnapshot::class)->getPage(limit: 1);

        $this->assertSame([$order->id], array_column($snapshot['orders'], 'order_id'));
        $this->assertSame(1, $snapshot['pagination']['limit']);
        $this->assertFalse($snapshot['pagination']['has_more']);
    }

    public function test_accepts_maximum_limit_of_five_hundred(): void
    {
        $expectedOrderIds = $this->createOrders(501);

        $snapshot = app(OrderJournalStatusSnapshot::class)->getPage(limit: 500);

        $this->assertSame(array_slice($expectedOrderIds, 0, 500), array_column($snapshot['orders'], 'order_id'));
        $this->assertSame(500, $snapshot['pagination']['limit']);
        $this->assertSame($expectedOrderIds[499], $snapshot['pagination']['next_cursor']);
        $this->assertTrue($snapshot['pagination']['has_more']);
    }

    public function test_rejects_limit_zero(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(OrderJournalStatusSnapshot::class)->getPage(limit: 0);
    }

    public function test_rejects_limit_above_five_hundred(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(OrderJournalStatusSnapshot::class)->getPage(limit: 501);
    }

    public function test_rejects_negative_cursor(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(OrderJournalStatusSnapshot::class)->getPage(afterOrderId: -1);
    }

    public function test_uses_the_lowest_database_id_for_duplicate_order_created_events(): void
    {
        $order = $this->createOrder();
        $firstEvent = $this->createOrderCreatedEvent($order, '00000000-0000-4000-8000-000000000002');
        $secondEvent = $this->createOrderCreatedEvent($order, '00000000-0000-4000-8000-000000000001');

        $snapshot = app(OrderJournalStatusSnapshot::class)->getPage();

        $this->assertLessThan($secondEvent->id, $firstEvent->id);
        $this->assertSame($firstEvent->event_id, $snapshot['orders'][0]['order_created_event_id']);
    }

    public function test_rejects_null_updated_at_and_identifies_the_order(): void
    {
        $order = $this->createOrder();
        DB::table('orders')->where('id', $order->id)->update(['updated_at' => null]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage((string) $order->id);

        app(OrderJournalStatusSnapshot::class)->getPage();
    }

    public function test_returns_only_the_six_snapshot_contract_fields(): void
    {
        $order = $this->createOrder();

        $snapshot = app(OrderJournalStatusSnapshot::class)->getPage();

        $this->assertSame([
            'order_id',
            'order_created_event_id',
            'status',
            'alasan_pembatalan',
            'sumber_pesanan',
            'status_updated_at',
        ], array_keys($snapshot['orders'][0]));
    }

    public function test_does_not_expose_customer_data_or_outbox_payload(): void
    {
        $order = $this->createOrder('CUSTOMER_PRIVATE_SENTINEL', 'MENU_PRIVATE_SENTINEL');
        $this->createOrderCreatedEvent(
            $order,
            '00000000-0000-4000-8000-000000000003',
            ['private_payload' => 'OUTBOX_PRIVATE_SENTINEL'],
        );

        $serializedSnapshot = json_encode(app(OrderJournalStatusSnapshot::class)->getPage(), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('CUSTOMER_PRIVATE_SENTINEL', $serializedSnapshot);
        $this->assertStringNotContainsString('MENU_PRIVATE_SENTINEL', $serializedSnapshot);
        $this->assertStringNotContainsString('OUTBOX_PRIVATE_SENTINEL', $serializedSnapshot);
    }

    public function test_full_scan_has_no_missing_or_duplicate_order_ids(): void
    {
        $expectedOrderIds = $this->createOrders(7);
        $scannedOrderIds = [];
        $cursor = null;
        $hasMore = true;

        while ($hasMore) {
            $snapshot = app(OrderJournalStatusSnapshot::class)->getPage(afterOrderId: $cursor, limit: 3);
            $scannedOrderIds = [...$scannedOrderIds, ...array_column($snapshot['orders'], 'order_id')];
            $cursor = $snapshot['pagination']['next_cursor'];
            $hasMore = $snapshot['pagination']['has_more'];
        }

        $this->assertSame($expectedOrderIds, $scannedOrderIds);
        $this->assertSame(count($expectedOrderIds), count(array_unique($scannedOrderIds)));
    }

    private function createOrder(string $customerName = 'Pelanggan uji', string $menuName = 'Seblak uji'): Order
    {
        return Order::query()->create([
            'nama_pelanggan' => $customerName,
            'nama_menu' => $menuName,
            'jumlah' => 1,
            'harga' => 12000,
            'total_harga' => 12000,
            'status' => 'diterima',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'lokal',
        ]);
    }

    /** @return list<int> */
    private function createOrders(int $count): array
    {
        $timestamp = now()->toDateTimeString();
        $rows = [];

        for ($index = 1; $index <= $count; $index++) {
            $rows[] = [
                'nama_pelanggan' => 'Pelanggan uji '.$index,
                'nama_menu' => 'Seblak uji',
                'jumlah' => 1,
                'harga' => 12000,
                'total_harga' => 12000,
                'status' => 'diterima',
                'alasan_pembatalan' => null,
                'sumber_pesanan' => 'lokal',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('orders')->insert($chunk);
        }

        return Order::query()->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    /** @param array<string, mixed> $payload */
    private function createOrderCreatedEvent(Order $order, string $eventId, array $payload = []): OutboxMessage
    {
        return OutboxMessage::query()->create([
            'event_id' => $eventId,
            'event_name' => 'order.created',
            'aggregate_type' => 'order',
            'aggregate_id' => (string) $order->id,
            'payload' => $payload,
        ]);
    }
}
