<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\OrderPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DailyOrderNumberTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function menu(string $kode, int $stok = 20): Menu
    {
        return Menu::create([
            'kode' => $kode,
            'nama_menu' => 'Menu '.$kode,
            'kategori' => 'makanan',
            'harga' => 3000,
            'satuan' => 'item',
            'tersedia' => true,
            'stok' => $stok,
        ]);
    }

    private function pesan(string $kode, int $jumlah = 1)
    {
        return $this->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => 'Pelanggan Harian',
            'metode_pembayaran' => 'tunai',
            'items' => [['kode_menu' => $kode, 'jumlah' => $jumlah]],
        ], ['Idempotency-Key' => (string) Str::uuid()]);
    }

    public function test_nomor_harian_berurutan_dan_kembali_ke_satu_besok_hari(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->andReturn(true));
        $this->menu('HARIAN1');

        Carbon::setTestNow(Carbon::parse('2026-12-07 09:00:00', 'Asia/Jakarta'));
        $pertama = $this->pesan('HARIAN1')->assertCreated();
        $kedua = $this->pesan('HARIAN1')->assertCreated();

        $this->assertSame(1, $pertama->json('data.daily_number'));
        $this->assertSame(2, $kedua->json('data.daily_number'));
        $this->assertNotSame($pertama->json('data.id'), $kedua->json('data.id'));

        $outbox = OutboxMessage::query()
            ->where('aggregate_id', (string) $pertama->json('data.id'))
            ->where('event_name', 'order.created')
            ->sole();
        $this->assertSame(1, $outbox->payload['data']['daily_number']);

        Carbon::setTestNow(Carbon::parse('2026-12-08 08:00:00', 'Asia/Jakarta'));
        $besok = $this->pesan('HARIAN1')->assertCreated();

        $this->assertSame(1, $besok->json('data.daily_number'));
        $this->assertNotSame($pertama->json('data.id'), $besok->json('data.id'));
        $this->assertDatabaseHas('orders', ['id' => $besok->json('data.id'), 'daily_number' => 1]);
    }

    public function test_nomor_harian_melanjutkan_daily_number_hari_itu_yang_sudah_ada(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->andReturn(false));
        $this->menu('HARIAN2');

        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00', 'Asia/Jakarta'));
        Order::query()->create([
            'daily_number' => 7,
            'nama_pelanggan' => 'Pesanan Lama',
            'nama_menu' => 'Menu HARIAN2',
            'jumlah' => 1,
            'harga' => 3000,
            'total_harga' => 3000,
            'metode_pembayaran' => 'tunai',
            'status_pembayaran' => 'lunas',
            'status' => 'selesai',
            'sumber_pesanan' => 'lokal',
        ]);

        $baru = $this->pesan('HARIAN2')->assertCreated();

        $this->assertSame(8, $baru->json('data.daily_number'));
    }
}
