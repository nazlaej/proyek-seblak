<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\OrderPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancellation_requires_reason_and_restock_happens_once(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldReceive('publish')->twice()->andReturn(false);
        $menu = Menu::create(['kode' => 'CNL001', 'nama_menu' => 'Seblak Test', 'kategori' => 'makanan', 'harga' => 10000, 'satuan' => 'porsi', 'tersedia' => true, 'stok' => 5]);
        $created = $this->postJson('/api/v1/pesanan', ['nama_pelanggan' => 'Test', 'items' => [['kode_menu' => 'CNL001', 'jumlah' => 2]]], ['Idempotency-Key' => '914e9147-c9b6-46a0-a7a0-c9ee91c10834'])->assertCreated();
        $orderId = $created->json('data.id');
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'stok' => 3]);
        $this->postJson("/api/v1/pesanan/{$orderId}/perubahan-status", ['status' => 'dibatalkan'])->assertUnprocessable();
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'stok' => 3]);
        $this->postJson("/api/v1/pesanan/{$orderId}/perubahan-status", ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Diminta pelanggan'])->assertOk()->assertJsonPath('data.alasan_pembatalan', 'Diminta pelanggan');
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'stok' => 5]);
        $statusEvent = OutboxMessage::query()->where('event_name', 'order.status_changed')->sole();
        $this->assertSame('dibatalkan', $statusEvent->payload['status']);
        $this->assertSame('Diminta pelanggan', $statusEvent->payload['alasan_pembatalan']);
        $this->assertSame(1, $statusEvent->payload['data']['daily_number']);
        $this->postJson("/api/v1/pesanan/{$orderId}/perubahan-status", ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Diminta pelanggan'])->assertStatus(409);
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'stok' => 5]);
        $this->assertSame(2, OutboxMessage::count());
    }
}
