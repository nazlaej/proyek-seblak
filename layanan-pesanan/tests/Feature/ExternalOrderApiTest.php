<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\OutboxMessage;
use App\Services\OrderPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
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

    public function test_whatsapp_order_is_stored_and_added_to_outbox(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->once()->andReturn(false));
        $this->createMenu();
        $response = $this->signedRequest([
            'sumber_pesanan' => 'whatsapp',
            'nama_pelanggan' => 'Pelanggan WA',
            'metode_pembayaran' => 'QRIS',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 2]],
        ], 'whatsapp', 'wa-order-001');

        $response->assertCreated()->assertJsonPath('data.sumber_pesanan', 'whatsapp');
        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'sumber_pesanan' => 'whatsapp',
            'external_order_id' => 'wa-order-001',
        ]);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 6]);
        $this->assertDatabaseHas('outbox_messages', ['event_name' => 'order.created']);
        $this->assertSame('whatsapp', OutboxMessage::sole()->payload['data']['sumber_pesanan']);
    }

    public function test_repeated_external_delivery_returns_existing_order_without_second_stock_decrement(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->once()->andReturn(false));
        $this->createMenu();
        $payload = [
            'sumber_pesanan' => 'gofood',
            'nama_pelanggan' => 'Pelanggan GoFood',
            'items' => [['kode_menu' => 'EXT001', 'jumlah' => 2]],
        ];

        $first = $this->signedRequest($payload, 'gofood', 'gf-order-1')->assertCreated();
        $second = $this->signedRequest($payload, 'gofood', 'gf-order-1')->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('outbox_messages', 1);
        $this->assertDatabaseHas('menus', ['kode' => 'EXT001', 'stok' => 6]);
    }

    public function test_reusing_external_id_with_different_payload_is_rejected(): void
    {
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->once()->andReturn(false));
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
