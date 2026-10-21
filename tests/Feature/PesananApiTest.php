<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Services\OrderPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesanan_berhasil_dibuat(): void
    {
        // Publisher hanya dimock pada pengujian ini.
        $this->mock(OrderPublisher::class, function ($mock) {
            $mock->shouldReceive('publish')
                ->once();
        });

        // Membuat menu untuk pengujian.
        Menu::create([
            'kode' => 'TEST001',
            'nama_menu' => 'Menu Pengujian',
            'kategori' => 'Makanan',
            'harga' => 5000,
            'satuan' => 'item',
            'tersedia' => true,
        ]);

        // Mengirim permintaan pembuatan pesanan.
        $response = $this->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => 'Pelanggan Test',
            'metode_pembayaran' => 'QRIS',
            'items' => [
                [
                    'kode_menu' => 'TEST001',
                    'jumlah' => 2,
                ],
            ],
        ]);

        // Memastikan API berhasil membuat pesanan.
        $response->assertStatus(201);

        // Memastikan pesanan tersimpan.
        $this->assertDatabaseHas('orders', [
            'nama_pelanggan' => 'Pelanggan Test',
            'metode_pembayaran' => 'QRIS',
        ]);

        // Memastikan detail pesanan tersimpan.
        $this->assertDatabaseHas('order_items', [
            'nama_menu' => 'Menu Pengujian',
            'jumlah' => 2,
        ]);
    }

    public function test_pesanan_gagal_jika_nama_pelanggan_kosong(): void
    {
        // Mengirim permintaan tanpa nama pelanggan.
        $response = $this->postJson('/api/v1/pesanan', [
            'metode_pembayaran' => 'QRIS',
            'items' => [
                [
                    'kode_menu' => 'TEST001',
                    'jumlah' => 2,
                ],
            ],
        ]);

        // Memastikan API menolak data yang tidak valid.
        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'nama_pelanggan',
        ]);
    }
}