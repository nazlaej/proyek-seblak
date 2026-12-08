<?php

namespace Tests\Feature;

use App\Exceptions\ConsumerDeadlineExceeded;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OutboxMessage;
use App\Services\OrderOutbox;
use App\Services\ProcessKitchenStatusCommand;
use App\Support\ConsumerDeadline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProcessKitchenStatusCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_expected_status_updates_order_and_publishes_one_status_event(): void
    {
        $order = $this->orderWithCreatedEvent('menunggu');
        $payload = $this->commandPayload($order, 'menunggu', 'diterima');
        $processor = app(ProcessKitchenStatusCommand::class);

        $event = $processor->process($payload, app(OrderOutbox::class));
        $duplicate = $processor->process($payload, app(OrderOutbox::class));

        $this->assertNotNull($event);
        $this->assertNull($duplicate);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diterima']);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status_sebelum' => 'menunggu',
            'status_sesudah' => 'diterima',
            'command_id' => $payload['command_id'],
        ]);
        $this->assertSame(2, OutboxMessage::query()->where('aggregate_id', (string) $order->id)->count());
        $this->assertSame('diterima', $event->payload['data']['status']);
        $this->assertSame('lunas', $event->payload['data']['status_pembayaran']);
    }

    public function test_stale_expected_status_rejects_command_without_writing_history_or_outbox(): void
    {
        $order = $this->orderWithCreatedEvent('diterima');
        $payload = $this->commandPayload($order, 'menunggu', 'diterima');
        $processor = app(ProcessKitchenStatusCommand::class);

        try {
            $processor->process($payload, app(OrderOutbox::class));
            $this->fail('Expected stale expected status to be rejected.');
        } catch (\DomainException $exception) {
            $this->assertSame('Status pesanan telah berubah; perintah Dapur ditolak.', $exception->getMessage());
        }

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diterima']);
        $this->assertDatabaseMissing('order_status_histories', ['command_id' => $payload['command_id']]);
        $this->assertSame(1, OutboxMessage::query()->where('aggregate_id', (string) $order->id)->count());
    }

    public function test_accepted_order_can_advance_to_cooking_with_matching_expected_status(): void
    {
        $order = $this->orderWithCreatedEvent('diterima');
        $payload = $this->commandPayload($order, 'diterima', 'dimasak');

        app(ProcessKitchenStatusCommand::class)->process($payload, app(OrderOutbox::class));

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'dimasak']);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status_sebelum' => 'diterima',
            'status_sesudah' => 'dimasak',
            'command_id' => $payload['command_id'],
        ]);
    }

    public function test_cooking_order_can_advance_to_ready_with_matching_expected_status(): void
    {
        $order = $this->orderWithCreatedEvent('dimasak');
        $payload = $this->commandPayload($order, 'dimasak', 'siap');

        app(ProcessKitchenStatusCommand::class)->process($payload, app(OrderOutbox::class));

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'siap']);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status_sebelum' => 'dimasak',
            'status_sesudah' => 'siap',
            'command_id' => $payload['command_id'],
        ]);
    }

    public function test_command_requires_expected_status(): void
    {
        $order = $this->orderWithCreatedEvent('menunggu');
        $payload = $this->commandPayload($order, 'menunggu', 'diterima');
        unset($payload['expected_status']);

        $this->expectException(\InvalidArgumentException::class);

        app(ProcessKitchenStatusCommand::class)->process($payload, app(OrderOutbox::class));
    }

    public function test_expired_database_deadline_rolls_back_status_transaction(): void
    {
        $order = $this->orderWithCreatedEvent('menunggu');
        $payload = $this->commandPayload($order, 'menunggu', 'diterima');

        try {
            app(ProcessKitchenStatusCommand::class)->process(
                $payload,
                app(OrderOutbox::class),
                ConsumerDeadline::afterSeconds(1),
                ConsumerDeadline::afterSeconds(0.000000001),
            );
            $this->fail('An expired database deadline must abort the transaction.');
        } catch (ConsumerDeadlineExceeded) {
            $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'menunggu']);
            $this->assertDatabaseMissing('order_status_histories', ['command_id' => $payload['command_id']]);
            $this->assertSame(1, OutboxMessage::query()->where('aggregate_id', (string) $order->id)->count());
        }
    }

    private function orderWithCreatedEvent(string $status): Order
    {
        $menu = Menu::create([
            'kode' => 'KSC001',
            'nama_menu' => 'Menu Command Test',
            'kategori' => 'makanan',
            'harga' => 3000,
            'satuan' => 'item',
            'tersedia' => true,
            'stok' => 10,
        ]);
        $order = Order::create([
            'nama_pelanggan' => 'Pelanggan Test',
            'nama_menu' => $menu->nama_menu,
            'jumlah' => 1,
            'harga' => 3000,
            'total_harga' => 3000,
            'metode_pembayaran' => 'tunai',
            'status_pembayaran' => 'lunas',
            'status' => $status,
        ]);
        $order->items()->create([
            'menu_id' => $menu->id,
            'nama_menu' => $menu->nama_menu,
            'jumlah' => 1,
            'harga_satuan' => 3000,
            'subtotal' => 3000,
        ]);
        app(OrderOutbox::class)->recordCreated($order);

        return $order;
    }

    /**
     * @return array<string, mixed>
     */
    private function commandPayload(Order $order, string $expectedStatus, string $newStatus): array
    {
        return [
            'event' => 'order.status_update_requested',
            'command_id' => (string) Str::uuid(),
            'order_id' => $order->id,
            'expected_status' => $expectedStatus,
            'status' => $newStatus,
            'actor' => ['id' => 7, 'name' => 'Dapur Test'],
            'occurred_at' => now()->toISOString(),
        ];
    }
}
