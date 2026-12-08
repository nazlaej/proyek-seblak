<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Topping;
use App\Models\User;
use App\Services\OrderPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderModifiersTest extends TestCase
{
    use RefreshDatabase;

    public function test_spice_surcharge_and_database_topping_prices_are_snapshotted(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->once());
        Menu::query()->create(['kode' => 'MOD001', 'nama_menu' => 'Seblak Original', 'kategori' => 'makanan', 'harga' => 10000, 'satuan' => 'porsi', 'tersedia' => true, 'stok' => 10]);
        $ceker = Topping::query()->create(['nama' => 'Ceker', 'harga' => 3000, 'aktif' => true, 'pakai_stok' => true, 'stok' => 10]);
        $bakso = Topping::query()->create(['nama' => 'Bakso', 'harga' => 2000, 'aktif' => true, 'pakai_stok' => false]);

        $response = $this->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => 'Pelanggan',
            'items' => [
                ['kode_menu' => 'MOD001', 'jumlah' => 1, 'level_pedas' => 2, 'toppings' => [['topping_id' => $ceker->id, 'jumlah' => 1]]],
                ['kode_menu' => 'MOD001', 'jumlah' => 1, 'level_pedas' => 5, 'toppings' => [['topping_id' => $bakso->id, 'jumlah' => 2, 'harga' => 0]]],
            ],
        ], ['Idempotency-Key' => '8d0c3e6f-a9a4-4a0b-bfd7-fba4f11c03f2'])->assertCreated();

        $this->assertSame(32000.0, (float) $response->json('data.total_harga'));
        $this->assertDatabaseHas('order_items', ['order_id' => $response->json('data.id'), 'level_pedas' => 2, 'biaya_pedas' => 0]);
        $this->assertDatabaseHas('order_items', ['order_id' => $response->json('data.id'), 'level_pedas' => 5, 'biaya_pedas' => 5000]);
        $this->assertDatabaseHas('toppings', ['id' => $ceker->id, 'stok' => 9]);
        $this->assertSame(2, $response->json('data.items.1.toppings.0.jumlah'));
    }

    public function test_spice_level_above_five_is_rejected_without_changing_stock(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $menu = Menu::query()->create(['kode' => 'MOD003', 'nama_menu' => 'Seblak', 'kategori' => 'makanan', 'harga' => 10000, 'satuan' => 'porsi', 'tersedia' => true, 'stok' => 4]);

        $this->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => 'Pelanggan',
            'items' => [['kode_menu' => 'MOD003', 'jumlah' => 1, 'level_pedas' => 6]],
        ], ['Idempotency-Key' => '2f761759-fec1-46b6-bbe1-0cd776f5646c'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.level_pedas');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'stok' => 4]);
    }

    public function test_cancel_restores_tracked_topping_stock_once_and_preserves_history(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldReceive('publish')->twice();
        Menu::query()->create(['kode' => 'MOD002', 'nama_menu' => 'Seblak', 'kategori' => 'makanan', 'harga' => 10000, 'satuan' => 'porsi', 'tersedia' => true, 'stok' => 5]);
        $topping = Topping::query()->create(['nama' => 'Ceker', 'harga' => 3000, 'aktif' => true, 'pakai_stok' => true, 'stok' => 5]);
        $created = $this->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => 'Pelanggan',
            'items' => [['kode_menu' => 'MOD002', 'jumlah' => 2, 'toppings' => [['topping_id' => $topping->id, 'jumlah' => 2]]]],
        ], ['Idempotency-Key' => 'a79f3f58-97b9-4bb2-b997-a6ea94ee3ea6'])->assertCreated();

        $orderId = $created->json('data.id');
        $this->assertDatabaseHas('toppings', ['id' => $topping->id, 'stok' => 1]);
        $this->postJson("/api/v1/pesanan/{$orderId}/perubahan-status", ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Permintaan pelanggan'])->assertOk();
        $this->postJson("/api/v1/pesanan/{$orderId}/perubahan-status", ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Permintaan pelanggan'])->assertStatus(409);
        $this->assertDatabaseHas('toppings', ['id' => $topping->id, 'stok' => 5]);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $orderId, 'status_sesudah' => 'dibatalkan', 'aktor_layanan' => 'kasir']);
    }
}
