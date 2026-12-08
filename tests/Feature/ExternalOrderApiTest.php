<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\OutboxMessage;
use App\Models\User;
use App\Services\OrderPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExternalOrderApiTest extends TestCase
{
    use RefreshDatabase;

    private const WHATSAPP_SECRET = 'test-whatsapp-secret-at-least-32-characters';

    private const GOFOOD_SECRET = 'test-gofood-secret-at-least-32-characters';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'external_orders.secrets.whatsapp' => self::WHATSAPP_SECRET,
            'external_orders.secrets.gofood' => self::GOFOOD_SECRET,
        ]);
    }

    private function createMenu(int $stock = 8): Menu
    {
        return Menu::create(['kode' => 'EXT001', 'nama_menu' => 'Seblak Test', 'kategori' => 'makanan', 'harga' => 12000, 'satuan' => 'porsi', 'tersedia' => true, 'stok' => $stock]);
    }

    private function signedRequest(array $payload, string $channel, string $idempotencyKey): TestResponse
    {
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $secret = config('external_orders.secrets.'.$channel);
        $signature = hash_hmac('sha256', $timestamp."\n".$channel."\n".$idempotencyKey."\n".$body, $secret);

        return $this->call('POST', '/api/v1/pesanan/eksternal', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_ORDER_CHANNEL' => $channel,
            'HTTP_X_ORDER_TIMESTAMP' => $timestamp,
            'HTTP_X_ORDER_SIGNATURE' => $signature,
            'HTTP_IDEMPOTENCY_KEY' => $idempotencyKey,
        ], $body);
    }

    public function test_external_order_requires_valid_channel_signature(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();
        $response = $this->postJson('/api/v1/pesanan/eksternal', [
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Unauthenticated',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 1]],
        ]);

        $response->assertUnauthorized();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 8]);
    }

    public function test_tampered_hmac_signature_is_rejected_without_creating_order(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();
        $body = json_encode([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Invalid signature',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 1]],
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $this->call('POST', '/api/v1/pesanan/eksternal', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_ORDER_CHANNEL' => 'whatsapp',
            'HTTP_X_ORDER_TIMESTAMP' => (string) now()->timestamp,
            'HTTP_X_ORDER_SIGNATURE' => str_repeat('0', 64),
            'HTTP_IDEMPOTENCY_KEY' => 'tampered-1',
        ], $body)->assertUnauthorized();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 8]);
    }

    public function test_authenticated_external_request_still_validates_order_payload(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();
        $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Invalid order',
            'items' => [],
        ], 'whatsapp', 'invalid-payload-1')->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 8]);
    }

    public function test_external_order_rejects_unknown_payment_method_without_side_effects_even_if_client_claims_paid(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();

        $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Metode tidak valid',
            'metode_pembayaran' => 'MetodeTidakValid',
            'status_pembayaran' => 'lunas',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 2]],
        ], 'whatsapp', 'invalid-payment-method')->assertUnprocessable()
            ->assertJsonValidationErrors('metode_pembayaran');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('outbox_messages', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 8]);
    }

    public function test_external_order_without_payment_method_is_stored_as_qris_awaiting_owner_confirmation(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();

        $response = $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Metode belum tercatat',
            'metode_pembayaran' => '',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 1]],
        ], 'whatsapp', 'empty-payment-method')->assertCreated()
            ->assertJsonPath('data.metode_pembayaran', 'QRIS')
            ->assertJsonPath('data.status_pembayaran', 'menunggu_konfirmasi_admin')
            ->assertJsonPath('data.sumber_pesanan', 'whatsapp');

        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'metode_pembayaran' => 'QRIS',
            'status_pembayaran' => 'menunggu_konfirmasi_admin',
            'sumber_pesanan' => 'whatsapp',
        ]);
        $this->assertDatabaseCount('outbox_messages', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 7]);
    }

    public function test_external_order_with_cash_method_is_stored_as_qris_awaiting_owner_confirmation(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();

        $response = $this->signedRequest([
            'sumber_pesanan' => 'gofood',
            'nama_pelanggan' => 'Tunai eksternal',
            'metode_pembayaran' => 'tunai',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 1]],
        ], 'gofood', 'external-cash-pending')->assertCreated()
            ->assertJsonPath('data.metode_pembayaran', 'QRIS')
            ->assertJsonPath('data.status_pembayaran', 'menunggu_konfirmasi_admin')
            ->assertJsonPath('data.sumber_pesanan', 'gofood');

        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'metode_pembayaran' => 'QRIS',
            'status_pembayaran' => 'menunggu_konfirmasi_admin',
            'sumber_pesanan' => 'gofood',
        ]);
        $this->assertDatabaseCount('outbox_messages', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 7]);
    }

    public function test_whatsapp_order_claiming_paid_still_waits_for_owner_verification_before_publishing(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();
        $response = $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Pelanggan WA',
            'metode_pembayaran' => 'QRIS',
            'status_pembayaran' => 'lunas',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 2]],
        ], 'whatsapp', 'wa-order-001');

        $response->assertCreated()
            ->assertJsonPath('data.sumber_pesanan', 'whatsapp')
            ->assertJsonPath('data.metode_pembayaran', 'QRIS')
            ->assertJsonPath('data.status_pembayaran', 'menunggu_konfirmasi_admin');
        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'sumber_pesanan' => 'whatsapp',
            'external_order_id' => 'wa-order-001',
            'status_pembayaran' => 'menunggu_konfirmasi_admin',
        ]);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 6]);
        $this->assertDatabaseCount('outbox_messages', 0);
    }

    public function test_external_qris_is_published_only_after_owner_verifies_settlement(): void
    {
        $publisher = $this->mock(OrderPublisher::class);
        $publisher->shouldReceive('publish')->once()->andReturn(true);
        $this->createMenu();
        $orderId = $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Pelanggan WA',
            'metode_pembayaran' => 'QRIS',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 1]],
        ], 'whatsapp', 'wa-qris-settlement')->assertCreated()
            ->assertJsonPath('data.metode_pembayaran', 'QRIS')
            ->assertJsonPath('data.status_pembayaran', 'menunggu_konfirmasi_admin')
            ->json('data.id');

        $this->assertDatabaseCount('outbox_messages', 0);
        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['pemilik']);
        $this->postJson("/api/v1/admin/pembayaran-qris/{$orderId}/konfirmasi", [
            'nominal_dikonfirmasi' => 12000,
            'hasil_pemeriksaan' => 'Settlement diverifikasi petugas.',
        ])->assertOk();

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status_pembayaran' => 'lunas']);
        $this->assertDatabaseHas('payment_status_histories', ['order_id' => $orderId, 'status_sesudah' => 'lunas', 'nominal_dikonfirmasi' => 12000]);
        $this->assertDatabaseCount('outbox_messages', 1);
        $outbox = OutboxMessage::sole();
        $this->assertSame('order.created', $outbox->event_name);
        $this->assertSame('QRIS', $outbox->payload['data']['metode_pembayaran']);
        $this->assertSame('lunas', $outbox->payload['data']['status_pembayaran']);
    }

    public function test_external_qris_order_appears_in_owner_payment_review_list(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();
        $orderId = $this->signedRequest([
            'sumber_pesanan' => 'gofood',
            'nama_pelanggan' => 'Pelanggan GoFood',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 1]],
        ], 'gofood', 'gf-review-list')->assertCreated()->json('data.id');

        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['pemilik']);
        $this->getJson('/api/v1/admin/pembayaran-qris')->assertOk()
            ->assertJsonPath('data.0.id', $orderId)
            ->assertJsonPath('data.0.metode_pembayaran', 'QRIS')
            ->assertJsonPath('data.0.status_pembayaran', 'menunggu_konfirmasi_admin');

        $this->assertDatabaseCount('outbox_messages', 0);
    }

    public function test_external_qris_rejection_does_not_publish_to_kitchen(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();
        $orderId = $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Pelanggan WA',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 1]],
        ], 'whatsapp', 'wa-qris-reject')->assertCreated()->json('data.id');

        Sanctum::actingAs(User::factory()->create(['role' => 'pemilik']), ['pemilik']);
        $this->postJson("/api/v1/admin/pembayaran-qris/{$orderId}/tolak", [
            'hasil_pemeriksaan' => 'Settlement tidak ditemukan pada kanal merchant.',
        ])->assertOk();

        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status_pembayaran' => 'ditolak']);
        $this->assertDatabaseHas('payment_status_histories', ['order_id' => $orderId, 'status_sesudah' => 'ditolak']);
        $this->assertDatabaseCount('outbox_messages', 0);
    }

    public function test_repeated_external_delivery_returns_existing_order_without_second_stock_decrement(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();
        $payload = [
            'sumber_pesanan' => 'gofood',
            'nama_pelanggan' => 'Pelanggan GoFood',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 2]],
        ];

        $first = $this->signedRequest($payload, 'gofood', 'gf-order-1')->assertCreated();
        $second = $this->signedRequest($payload, 'gofood', 'gf-order-1')->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame('menunggu_konfirmasi_admin', $first->json('data.status_pembayaran'));
        $this->assertSame('menunggu_konfirmasi_admin', $second->json('data.status_pembayaran'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('outbox_messages', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 6]);
    }

    public function test_reusing_external_id_with_different_payload_is_rejected(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldNotReceive('publish'));
        $this->createMenu();
        $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Pelanggan WA',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 1]],
        ], 'whatsapp', 'same-channel-id')->assertCreated();

        $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Pelanggan WA',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 2]],
        ], 'whatsapp', 'same-channel-id')->assertStatus(409);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 7]);
    }

    public function test_channel_header_and_signed_source_must_match(): void
    {
        $this->createMenu();
        $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Mismatched channel',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 1]],
        ], 'gofood', 'mismatch-1')->assertStatus(422);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 8]);
    }
}
