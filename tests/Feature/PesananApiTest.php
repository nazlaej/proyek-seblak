<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\CreateOrder;
use App\Services\OrderOutbox;
use App\Services\OrderPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PesananApiTest extends TestCase
{
    use RefreshDatabase;

    private function menu(string $kode, int $stok = 10): Menu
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

    private function buatPesanan(string $kode, int $jumlah = 2): TestResponse
    {
        return $this->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => 'Pelanggan Test',
            'metode_pembayaran' => 'tunai',
            'items' => [['kode_menu' => $kode, 'jumlah' => $jumlah]],
        ], ['Idempotency-Key' => (string) Str::uuid()]);
    }

    public function test_pesanan_berhasil_dan_outbox_dibuat_dalam_transaksi(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->once()->andReturn(false));
        $this->menu('TEST001');

        $response = $this->buatPesanan('TEST001');

        $response->assertCreated();
        $this->assertDatabaseHas('orders', ['nama_pelanggan' => 'Pelanggan Test']);
        $this->assertDatabaseHas('order_items', ['nama_menu' => 'Menu TEST001', 'jumlah' => 2]);
        $outbox = OutboxMessage::sole();
        $this->assertSame('order.created', $outbox->event_name);
        $this->assertSame($outbox->event_id, $outbox->payload['event_id']);
        $this->assertSame($response->json('data.id'), $outbox->payload['data']['id']);
        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'status_pembayaran' => 'lunas',
        ]);
        $this->assertSame('menunggu', $outbox->payload['data']['status']);
        $this->assertSame('tunai', $outbox->payload['data']['metode_pembayaran']);
        $this->assertSame('lunas', $outbox->payload['data']['status_pembayaran']);
        $this->assertNull($outbox->published_at);
    }

    public function test_local_order_without_payment_method_defaults_to_paid_cash_in_order_and_outbox(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldReceive('publish')->once()->andReturn(true);
        $this->menu('CASH001');

        $response = $this->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => 'Pelanggan Tunai',
            'items' => [['kode_menu' => 'CASH001', 'jumlah' => 1]],
        ], ['Idempotency-Key' => (string) Str::uuid()])->assertCreated();

        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'metode_pembayaran' => 'tunai',
            'status_pembayaran' => 'lunas',
        ]);
        $outbox = OutboxMessage::sole();
        $this->assertSame('menunggu', $outbox->payload['data']['status']);
        $this->assertSame('tunai', $outbox->payload['data']['metode_pembayaran']);
        $this->assertSame('lunas', $outbox->payload['data']['status_pembayaran']);
    }

    public function test_order_and_outbox_roll_back_together_when_outbox_creation_fails(): void
    {
        $menu = $this->menu('TXN001', 5);
        $outbox = $this->mock(OrderOutbox::class);
        $outbox->shouldReceive('recordCreated')->once()->andThrow(new \RuntimeException('Outbox write failed.'));

        try {
            app(CreateOrder::class)->handle([
                'nama_pelanggan' => 'Pelanggan Test',
                'metode_pembayaran' => 'tunai',
                'items' => [['kode_menu' => 'TXN001', 'jumlah' => 2]],
            ], 'lokal', $outbox);
            $this->fail('Expected the outbox write to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Outbox write failed.', $exception->getMessage());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('order_status_histories', 0);
        $this->assertDatabaseCount('payment_status_histories', 0);
        $this->assertDatabaseCount('outbox_messages', 0);
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'stok' => 5]);
    }

    public function test_checkout_duplicate_with_same_key_returns_existing_order_without_repeating_side_effects(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldNotReceive('publish');
        $this->menu('IDEM001', 5);
        $payload = ['nama_pelanggan' => 'Pelanggan Idempoten', 'metode_pembayaran' => 'QRIS', 'items' => [['kode_menu' => 'IDEM001', 'jumlah' => 2]]];
        $headers = ['Idempotency-Key' => 'a08c8342-e117-4cf5-ae09-59a8b32c563a'];

        $first = $this->postJson('/api/v1/pesanan', $payload, $headers)->assertCreated();
        $second = $this->postJson('/api/v1/pesanan', $payload, $headers)->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertCount(1, $second->json('data.items'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('outbox_messages', 0);
        $this->assertDatabaseHas('orders', ['id' => $first->json('data.id'), 'status_pembayaran' => 'menunggu_pembayaran']);
        $this->assertDatabaseHas('menus', ['kode' => 'IDEM001', 'stok' => 3]);
    }

    public function test_checkout_hash_and_saved_order_use_the_same_canonical_payload(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldNotReceive('publish');
        $menu = $this->menu('IDEM004', 5);
        $headers = ['Idempotency-Key' => 'd44318be-d9ec-43e8-a370-88cd0efb29ca'];
        $canonical = [
            'nama_pelanggan' => 'Pelanggan Kanonis',
            'metode_pembayaran' => 'QRIS',
            'items' => [['kode_menu' => 'IDEM004', 'jumlah' => 2, 'level_pedas' => 0, 'catatan' => null, 'toppings' => []]],
        ];
        $expectedHash = hash('sha256', json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $first = $this->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => '  Pelanggan Kanonis  ',
            'metode_pembayaran' => ' QRIS ',
            'items' => [['kode_menu' => ' IDEM004 ', 'jumlah' => '2', 'level_pedas' => 0, 'catatan' => null, 'toppings' => []]],
        ], $headers)->assertCreated();
        $second = $this->postJson('/api/v1/pesanan', $canonical, $headers)->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseHas('orders', [
            'id' => $first->json('data.id'),
            'nama_pelanggan' => 'Pelanggan Kanonis',
            'metode_pembayaran' => 'QRIS',
            'external_order_id' => $headers['Idempotency-Key'],
            'external_payload_hash' => $expectedHash,
        ]);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseHas('order_items', ['order_id' => $first->json('data.id'), 'menu_id' => $menu->id, 'jumlah' => 2]);
        $this->assertDatabaseCount('outbox_messages', 0);
        $this->assertDatabaseHas('orders', ['id' => $first->json('data.id'), 'status_pembayaran' => 'menunggu_pembayaran']);
        $this->assertDatabaseHas('menus', ['kode' => 'IDEM004', 'stok' => 3]);
    }

    public function test_checkout_rejects_same_key_with_different_payload_without_side_effects(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->once()->andReturn(true));
        $this->menu('IDEM002', 5);
        $headers = ['Idempotency-Key' => '7d1308b3-42d7-4303-927f-12c247e9b75f'];

        $this->postJson('/api/v1/pesanan', ['nama_pelanggan' => 'Pelanggan', 'items' => [['kode_menu' => 'IDEM002', 'jumlah' => 1]]], $headers)->assertCreated();
        $this->postJson('/api/v1/pesanan', ['nama_pelanggan' => 'Pelanggan', 'items' => [['kode_menu' => 'IDEM002', 'jumlah' => 2]]], $headers)
            ->assertStatus(409)
            ->assertJsonPath('title', 'Konflik idempotensi');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('outbox_messages', 1);
        $this->assertDatabaseHas('menus', ['kode' => 'IDEM002', 'stok' => 4]);
    }

    public function test_checkout_requires_a_valid_idempotency_uuid(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->menu('IDEM003');

        $payload = ['nama_pelanggan' => 'Pelanggan', 'items' => [['kode_menu' => 'IDEM003', 'jumlah' => 1]]];
        $this->postJson('/api/v1/pesanan', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.Idempotency-Key.0', 'Header Idempotency-Key wajib berisi UUID yang valid.');
        $this->postJson('/api/v1/pesanan', $payload, ['Idempotency-Key' => 'invalid-key'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.Idempotency-Key.0', 'Header Idempotency-Key wajib berisi UUID yang valid.');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_validasi_api_memakai_problem_details_dengan_errors(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->postJson('/api/v1/pesanan', ['items' => []])
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('status', 422)
            ->assertJsonPath('instance', '/api/v1/pesanan')
            ->assertJsonStructure(['type', 'title', 'detail', 'errors' => ['nama_pelanggan', 'items']]);
    }

    public function test_stok_berkurang_saat_pesanan_dibuat(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->once());
        $this->menu('TEST002', 10);

        $this->buatPesanan('TEST002', 3)->assertCreated();

        $this->assertDatabaseHas('menus', ['kode' => 'TEST002', 'stok' => 7]);
    }

    public function test_stok_tidak_cukup_membatalkan_transaksi_pesanan_dan_outbox(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->menu('TEST003', 2);

        $this->buatPesanan('TEST003', 5)
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('status', 422)
            ->assertJsonStructure(['errors' => ['items']]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('outbox_messages', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'TEST003', 'stok' => 2]);
    }

    public function test_pesanan_tidak_ditemukan_memakai_problem_details(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->getJson('/api/v1/pesanan/999999')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('status', 404)
            ->assertJsonPath('instance', '/api/v1/pesanan/999999');
    }

    public function test_rute_api_tidak_dikenal_memakai_problem_details(): void
    {
        $this->getJson('/api/v1/tidak-ada')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('status', 404)
            ->assertJsonPath('instance', '/api/v1/tidak-ada');
    }

    public function test_perubahan_status_yang_ditolak_memakai_problem_details(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $order = Order::create([
            'nama_pelanggan' => 'Pelanggan Test',
            'nama_menu' => 'Menu Test',
            'jumlah' => 1,
            'harga' => 5000,
            'total_harga' => 5000,
            'status' => 'selesai',
        ]);

        $this->postJson('/api/v1/pesanan/'.$order->id.'/perubahan-status', ['status' => 'dimasak'])
            ->assertStatus(409)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('status', 409)
            ->assertJsonPath('status_sekarang', 'selesai')
            ->assertJsonPath('status_diminta', 'dimasak');
    }

    public function test_kasir_can_mark_a_ready_order_as_completed_and_publish_status(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldReceive('publish')->once()->andReturn(true);
        $order = Order::create([
            'nama_pelanggan' => 'Pelanggan Test',
            'nama_menu' => 'Menu Test',
            'jumlah' => 1,
            'harga' => 5000,
            'total_harga' => 5000,
            'status' => 'siap',
        ]);

        $this->postJson('/api/v1/pesanan/'.$order->id.'/perubahan-status', ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'selesai']);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status_sebelum' => 'siap',
            'status_sesudah' => 'selesai',
            'aktor_layanan' => 'kasir',
        ]);
        $statusEvent = OutboxMessage::query()->where('event_name', 'order.status_changed')->sole();
        $this->assertSame((string) $order->id, $statusEvent->aggregate_id);
        $this->assertSame('selesai', $statusEvent->payload['status']);
        $this->assertSame($order->id, $statusEvent->payload['data']['id']);
    }

    public function test_pembatalan_mengunci_pesanan_mengembalikan_stok_satu_kali(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->twice());
        $this->menu('TEST008', 10);
        $created = $this->buatPesanan('TEST008', 3)->assertCreated();
        $orderId = $created->json('data.id');
        $this->assertDatabaseHas('menus', ['kode' => 'TEST008', 'stok' => 7]);

        $this->postJson('/api/v1/pesanan/'.$orderId.'/perubahan-status', ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Permintaan pelanggan'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');
        $this->assertDatabaseHas('menus', ['kode' => 'TEST008', 'stok' => 10]);
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'alasan_pembatalan' => 'Permintaan pelanggan']);

        $this->postJson('/api/v1/pesanan/'.$orderId.'/perubahan-status', ['status' => 'dibatalkan', 'alasan_pembatalan' => 'Permintaan pelanggan'])
            ->assertStatus(409)
            ->assertHeader('Content-Type', 'application/problem+json');
        $this->assertDatabaseHas('menus', ['kode' => 'TEST008', 'stok' => 10]);
    }

    public function test_detail_pelanggan_tidak_membocorkan_alasan_pembatalan(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $order = Order::create([
            'nama_pelanggan' => 'Pelanggan Test',
            'nama_menu' => 'Seblak',
            'jumlah' => 1,
            'harga' => 12000,
            'total_harga' => 12000,
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Catatan internal kasir',
        ]);

        $this->getJson('/api/v1/pesanan/'.$order->id)
            ->assertOk()
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonPath('data.status', 'dibatalkan')
            ->assertJsonMissingPath('data.alasan_pembatalan');
    }

    public function test_endpoint_lama_mencatat_outbox_dan_kompatibel_dengan_publisher_baru(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['kasir', 'pemilik']);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->once()->andReturn(true));
        $menu = Menu::create([
            'kode' => 'LEGACY01',
            'nama_menu' => 'Ceker',
            'kategori' => 'makanan',
            'harga' => 12000,
            'satuan' => 'porsi',
            'tersedia' => true,
            'stok' => 10,
        ]);

        $response = $this->postJson('/api/orders', [
            'nama_pelanggan' => 'Pelanggan Legacy',
            'nama_menu' => 'Ceker',
            'jumlah' => 2,
            'harga' => 1,
            'metode_pembayaran' => 'tunai',
        ], ['Idempotency-Key' => '0ba657af-6693-4d09-958f-e1bbcc817d2e']);

        $response->assertCreated();
        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'harga' => 24000,
            'total_harga' => 24000,
        ]);
        $this->assertDatabaseHas('menus', ['kode' => 'LEGACY01', 'stok' => 8]);
        $this->assertDatabaseHas('order_items', ['order_id' => $response->json('data.id'), 'menu_id' => $menu->id, 'jumlah' => 2]);
        $this->assertDatabaseCount('outbox_messages', 1);
        $this->assertSame('order.created', OutboxMessage::sole()->event_name);
        $this->assertSame($response->json('data.id'), OutboxMessage::sole()->payload['data']['id']);
    }

    public function test_endpoint_lama_rejects_unauthenticated_and_unprivileged_requests(): void
    {
        $payload = [
            'nama_pelanggan' => 'Pelanggan Legacy',
            'nama_menu' => 'Ceker',
            'jumlah' => 1,
        ];
        $headers = ['Idempotency-Key' => 'f47e2191-ed59-42e5-927f-5b6a978cf460'];

        $this->postJson('/api/orders', $payload, $headers)->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(['role' => 'dapur']), ['dapur']);
        $this->postJson('/api/orders', $payload, $headers)->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_endpoint_lama_rejects_missing_or_ambiguous_menu_names(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldNotReceive('publish');
        $headers = ['Idempotency-Key' => '10b54a0e-18ab-4eb1-aa07-ac6cb0e7e991'];

        $payload = ['nama_pelanggan' => 'Pelanggan', 'nama_menu' => 'Tidak Ada', 'jumlah' => 1];
        $this->postJson('/api/orders', $payload, $headers)
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama_menu.0', 'Nama menu tidak ditemukan atau tidak unik pada katalog.');

        $this->menu('DUP001');
        Menu::create([
            'kode' => 'DUP002',
            'nama_menu' => 'Menu DUP001',
            'kategori' => 'makanan',
            'harga' => 4000,
            'satuan' => 'item',
            'tersedia' => true,
            'stok' => 10,
        ]);
        $payload['nama_menu'] = 'Menu DUP001';
        $this->postJson('/api/orders', $payload, $headers)
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama_menu.0', 'Nama menu tidak ditemukan atau tidak unik pada katalog.');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_endpoint_lama_is_idempotent_and_conflicts_when_payload_changes(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['kasir', 'pemilik']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldReceive('publish')->once()->andReturn(true);
        $menu = $this->menu('LEGACY02', 5);
        $key = 'b7e9a31a-1fd3-42da-9c50-4f3ea4f8912b';
        $payload = [
            'nama_pelanggan' => 'Pelanggan Idempoten',
            'nama_menu' => $menu->nama_menu,
            'jumlah' => 2,
            'harga' => 1,
        ];

        $first = $this->postJson('/api/orders', $payload, ['Idempotency-Key' => $key])->assertCreated();
        $retry = $this->postJson('/api/orders', $payload, ['Idempotency-Key' => $key])->assertOk();
        $this->assertSame($first->json('data.id'), $retry->json('data.id'));

        $payload['jumlah'] = 3;
        $this->postJson('/api/orders', $payload, ['Idempotency-Key' => $key])
            ->assertStatus(409)
            ->assertJsonPath('title', 'Konflik idempotensi');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('outbox_messages', 1);
        $this->assertDatabaseHas('menus', ['kode' => 'LEGACY02', 'stok' => 3]);
    }

    public function test_publisher_keeps_outbox_pending_and_logs_only_sanitized_diagnostics(): void
    {
        $outbox = OutboxMessage::create([
            'event_id' => (string) Str::uuid(),
            'event_name' => 'order.created',
            'aggregate_type' => 'order',
            'aggregate_id' => '999',
            'payload' => ['event_id' => 'test', 'event' => 'order.created', 'data' => ['id' => 999], 'occurred_at' => now()->toISOString()],
        ]);
        Log::spy();
        config([
            'rabbitmq.host' => '127.0.0.1',
            'rabbitmq.port' => 1,
            'rabbitmq.user' => 'publisher-test-user-secret',
            'rabbitmq.password' => 'publisher-test-password-secret',
            'rabbitmq.vhost' => '/publisher-test-vhost-secret',
        ]);

        $this->assertFalse(app(OrderPublisher::class)->publish($outbox));

        $outbox->refresh();
        $this->assertNull($outbox->published_at);
        $this->assertSame(1, $outbox->attempts);
        $this->assertIsString($outbox->last_error);
        $this->assertStringStartsWith('Broker ', $outbox->last_error);
        $this->assertStringNotContainsString('publisher-test-user-secret', $outbox->last_error);
        $this->assertStringNotContainsString('publisher-test-password-secret', $outbox->last_error);
        $this->assertStringNotContainsString('publisher-test-vhost-secret', $outbox->last_error);
        Log::shouldHaveReceived('error')->once()->with(
            'Outbox event gagal dikirim; pesan tetap tertunda',
            \Mockery::on(fn (array $context): bool => array_keys($context) === ['event_id', 'event', 'aggregate_id', 'error', 'exception', 'error_code']
                && $context['event_id'] === $outbox->event_id
                && $context['event'] === 'order.created'
                && $context['aggregate_id'] === '999'
                && $context['error'] === $outbox->last_error
                && is_string($context['exception'])
                && is_int($context['error_code'])
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'publisher-test-user-secret')
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'publisher-test-password-secret')
                && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'publisher-test-vhost-secret')),
        );
    }

    public function test_qris_stays_pending_until_owner_verifies_then_publishes_once_with_customer_note(): void
    {
        $cashier = User::factory()->create(['role' => 'kasir']);
        Sanctum::actingAs($cashier, ['kasir']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldReceive('publish')->once()->andReturn(true);
        $menu = $this->menu('QRIS01', 5);
        $payload = [
            'nama_pelanggan' => 'Pelanggan QRIS',
            'metode_pembayaran' => 'QRIS',
            'catatan_pesanan' => 'Kuah dipisah',
            'items' => [['kode_menu' => 'QRIS01', 'jumlah' => 2, 'toppings' => []]],
        ];

        $created = $this->postJson('/api/v1/pesanan', $payload, ['Idempotency-Key' => (string) Str::uuid()])->assertCreated();
        $orderId = $created->json('data.id');
        $this->assertSame('menunggu_pembayaran', $created->json('data.status_pembayaran'));
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'catatan_pesanan' => 'Kuah dipisah', 'status_pembayaran' => 'menunggu_pembayaran']);
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'stok' => 3]);
        $this->assertDatabaseCount('outbox_messages', 0);

        $this->postJson("/api/v1/pesanan/{$orderId}/pembayaran/qris/ajukan-konfirmasi", [])->assertOk();
        $this->assertDatabaseCount('outbox_messages', 0);
        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['pemilik']);
        $body = ['nominal_dikonfirmasi' => 6000, 'hasil_pemeriksaan' => 'Terlihat pada kanal merchant.'];
        $this->postJson("/api/v1/admin/pembayaran-qris/{$orderId}/konfirmasi", $body)->assertOk();
        $this->postJson("/api/v1/admin/pembayaran-qris/{$orderId}/konfirmasi", $body)->assertStatus(409);

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status_pembayaran' => 'lunas', 'catatan_pesanan' => 'Kuah dipisah']);
        $this->assertDatabaseHas('payment_status_histories', ['order_id' => $orderId, 'status_sesudah' => 'lunas', 'nominal_dikonfirmasi' => 6000]);
        $this->assertDatabaseCount('outbox_messages', 1);
        $outbox = OutboxMessage::sole();
        $this->assertSame('Kuah dipisah', $outbox->payload['data']['catatan_pesanan']);
        $this->assertSame('menunggu', $outbox->payload['data']['status']);
        $this->assertSame('QRIS', $outbox->payload['data']['metode_pembayaran']);
        $this->assertSame('lunas', $outbox->payload['data']['status_pembayaran']);
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'stok' => 3]);
    }

    public function test_qris_rejection_does_not_publish_to_kitchen(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'kasir']), ['kasir']);
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldNotReceive('publish');
        $this->menu('QRIS02');
        $orderId = $this->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => 'Pelanggan QRIS', 'metode_pembayaran' => 'QRIS',
            'items' => [['kode_menu' => 'QRIS02', 'jumlah' => 1]],
        ], ['Idempotency-Key' => (string) Str::uuid()])->assertCreated()->json('data.id');
        $this->postJson("/api/v1/pesanan/{$orderId}/pembayaran/qris/ajukan-konfirmasi", [])->assertOk();
        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['pemilik']);

        $this->postJson("/api/v1/admin/pembayaran-qris/{$orderId}/tolak", ['hasil_pemeriksaan' => 'Tidak ditemukan'])->assertOk();

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status_pembayaran' => 'ditolak']);
        $this->assertDatabaseCount('outbox_messages', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'QRIS02', 'stok' => 9]);
    }

    public function test_owner_can_create_and_edit_product_menu_with_optional_photo_replacement(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['pemilik']);

        $created = $this->post('/api/v1/admin/menu', [
            'nama_menu' => 'Seblak Original',
            'deskripsi' => 'Seblak kuah pedas dengan kerupuk.',
            'kategori' => 'makanan',
            'harga' => 15000,
            'stok' => 12,
            'foto' => UploadedFile::fake()->image('seblak.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('data.nama_menu', 'Seblak Original')
            ->assertJsonPath('data.deskripsi', 'Seblak kuah pedas dengan kerupuk.')
            ->assertJsonPath('data.kategori', 'makanan')
            ->assertJsonPath('data.harga', '15000.00')
            ->assertJsonPath('data.stok', 12)
            ->assertJsonPath('data.tersedia', true);

        $menu = Menu::query()->findOrFail($created->json('data.id'));
        $originalPhotoPath = $menu->foto_path;
        Storage::disk('public')->assertExists($originalPhotoPath);
        $this->assertStringContainsString('/storage/'.$originalPhotoPath, $created->json('data.foto_url'));
        $this->getJson('/api/v1/admin/menu')->assertOk()
            ->assertJsonPath('data.0.id', $menu->id)
            ->assertJsonPath('data.0.deskripsi', 'Seblak kuah pedas dengan kerupuk.')
            ->assertJsonPath('data.0.foto_url', $created->json('data.foto_url'));

        $this->post('/api/v1/admin/menu/'.$menu->id, [
            'nama_menu' => 'Seblak Original Spesial',
            'deskripsi' => 'Seblak kuah pedas level pilihan.',
            'kategori' => 'makanan-pedas',
            'harga' => 18000,
            'stok' => 8,
            'tersedia' => '1',
        ], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonPath('data.nama_menu', 'Seblak Original Spesial')
            ->assertJsonPath('data.deskripsi', 'Seblak kuah pedas level pilihan.')
            ->assertJsonPath('data.harga', '18000.00')
            ->assertJsonPath('data.stok', 8);

        $menu->refresh();
        $this->assertSame($originalPhotoPath, $menu->foto_path);
        Storage::disk('public')->assertExists($originalPhotoPath);

        $replaced = $this->post('/api/v1/admin/menu/'.$menu->id, [
            'nama_menu' => 'Seblak Original Spesial',
            'kategori' => 'makanan-pedas',
            'harga' => 18000,
            'stok' => 8,
            'tersedia' => '1',
            'deskripsi' => 'Seblak kuah pedas level pilihan.',
            'foto' => UploadedFile::fake()->image('seblak-baru.png'),
        ], ['Accept' => 'application/json'])->assertOk();

        $menu->refresh();
        $this->assertNotSame($originalPhotoPath, $menu->foto_path);
        Storage::disk('public')->assertExists($menu->foto_path);
        Storage::disk('public')->assertExists($originalPhotoPath);
        $this->assertStringContainsString('/storage/'.$menu->foto_path, $replaced->json('data.foto_url'));
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'nama_menu' => 'Seblak Original Spesial', 'deskripsi' => 'Seblak kuah pedas level pilihan.']);
    }

    public function test_deleting_a_menu_deactivates_it_and_preserves_order_history(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['pemilik']);
        $menu = $this->menu('SAFE001');
        $order = Order::query()->create([
            'nama_pelanggan' => 'Pelanggan Riwayat',
            'nama_menu' => $menu->nama_menu,
            'jumlah' => 1,
            'harga' => $menu->harga,
            'total_harga' => $menu->harga,
            'metode_pembayaran' => 'tunai',
        ]);
        $orderItem = $order->items()->create([
            'menu_id' => $menu->id,
            'nama_menu' => $menu->nama_menu,
            'jumlah' => 1,
            'harga_satuan' => $menu->harga,
            'subtotal' => $menu->harga,
        ]);

        $this->deleteJson('/api/v1/admin/menu/'.$menu->id)
            ->assertOk()
            ->assertJsonPath('data.tersedia', false)
            ->assertJsonPath('message', 'Menu dinonaktifkan agar riwayat transaksi tetap utuh.');

        $this->assertModelExists($menu->refresh());
        $this->assertModelExists($orderItem->refresh());
        $this->assertDatabaseHas('menus', ['id' => $menu->id, 'tersedia' => false]);
    }

    public function test_only_owner_can_manage_menu_products_and_photo_validation_is_enforced(): void
    {
        $this->getJson('/api/v1/admin/menu')->assertUnauthorized();
        $this->postJson('/api/v1/admin/menu', [])->assertUnauthorized();

        $cashier = User::factory()->create(['role' => 'kasir']);
        Sanctum::actingAs($cashier, ['kasir']);

        $this->getJson('/api/v1/admin/menu')->assertForbidden();
        $this->postJson('/api/v1/admin/menu', [
            'nama_menu' => 'Menu Kasir',
            'kategori' => 'makanan',
            'harga' => 10000,
            'stok' => 5,
        ])->assertForbidden();
        $this->getJson('/api/v1/menu')->assertOk();

        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['pemilik']);
        $this->post('/api/v1/admin/menu', [
            'nama_menu' => 'Menu Tanpa Foto',
            'kategori' => 'makanan',
            'harga' => 10000,
            'stok' => 5,
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()
            ->assertJsonValidationErrors('foto');

        $this->post('/api/v1/admin/menu', [
            'nama_menu' => 'Menu Foto Besar',
            'kategori' => 'makanan',
            'harga' => 10000,
            'stok' => 5,
            'foto' => UploadedFile::fake()->image('besar.jpg')->size(5121),
        ], ['Accept' => 'application/json'])->assertUnprocessable()
            ->assertJsonValidationErrors('foto');
    }
}
