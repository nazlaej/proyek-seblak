<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'whatsapp.verify_token' => 'verify-me',
            'whatsapp.app_secret' => 'test-app-secret',
        ]);
        Menu::create([
            'kode' => 'MIN009',
            'nama_menu' => 'Milo Es',
            'kategori' => 'minuman',
            'harga' => 8000,
            'satuan' => 'porsi',
            'tersedia' => true,
            'stok' => 10,
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(string $wamid = 'wamid.TEST1', string $retailer = 'MIN009', int $qty = 1): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '123',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => ['display_phone_number' => '15550001111', 'phone_number_id' => '1555'],
                        'contacts' => [['profile' => ['name' => 'PAK RIZKI'], 'wa_id' => '62812']],
                        'messages' => [[
                            'from' => '62812',
                            'id' => $wamid,
                            'timestamp' => '1734000000',
                            'type' => 'order',
                            'order' => [
                                'catalog_id' => 'cat',
                                'text' => 'Pesanan',
                                'product_items' => [[
                                    'product_retailer_id' => $retailer,
                                    'quantity' => $qty,
                                    'item_price' => 8000,
                                    'currency' => 'IDR',
                                ]],
                            ],
                        ]],
                    ],
                ]],
            ]],
        ];
    }

    private function kirim(array $payload, ?string $secret = 'test-app-secret')
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $sig = 'sha256='.hash_hmac('sha256', $body, (string) $secret);

        return $this->call('POST', '/api/v1/webhook/whatsapp', [], [], [], [
            'HTTP_X_HUB_SIGNATURE_256' => $sig,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], $body);
    }

    /** @return array<string, mixed> */
    private function payloadText(string $body, string $wamid = 'wamid.TEXT1'): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '123',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => ['display_phone_number' => '15550001111', 'phone_number_id' => '1555'],
                        'contacts' => [['profile' => ['name' => 'PAK RIZKI'], 'wa_id' => '62812']],
                        'messages' => [[
                            'from' => '62812',
                            'id' => $wamid,
                            'timestamp' => '1734000000',
                            'type' => 'text',
                            'text' => ['body' => $body],
                        ]],
                    ],
                ]],
            ]],
        ];
    }

    public function test_verification_challenge_is_returned_with_correct_token(): void
    {
        $this->get('/api/v1/webhook/whatsapp?hub_mode=subscribe&hub_verify_token=verify-me&hub_challenge=12345')
            ->assertOk()
            ->assertSee('12345');
    }

    public function test_verification_is_rejected_with_wrong_token(): void
    {
        $this->get('/api/v1/webhook/whatsapp?hub_mode=subscribe&hub_verify_token=salah&hub_challenge=12345')
            ->assertForbidden();
    }

    public function test_invalid_signature_is_rejected_without_creating_order(): void
    {
        $this->kirim($this->payload(), 'secret-salah')->assertUnauthorized();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_valid_signed_order_creates_qris_awaiting_owner_confirmation(): void
    {
        $this->kirim($this->payload())->assertOk();

        $order = Order::query()->where('sumber_pesanan', 'whatsapp')->firstOrFail();
        $this->assertSame('QRIS', $order->metode_pembayaran);
        $this->assertSame('menunggu_konfirmasi_admin', $order->status_pembayaran);
        $this->assertSame('PAK RIZKI', $order->nama_pelanggan);
        $this->assertSame(9, Menu::query()->where('kode', 'MIN009')->value('stok'));
        $this->assertDatabaseCount('outbox_messages', 0);
    }

    public function test_duplicate_message_id_does_not_create_second_order_or_decrement_stock_twice(): void
    {
        $this->kirim($this->payload())->assertOk();
        $this->kirim($this->payload())->assertOk();

        $this->assertSame(1, Order::query()->where('sumber_pesanan', 'whatsapp')->count());
        $this->assertSame(9, Menu::query()->where('kode', 'MIN009')->value('stok'));
    }

    public function test_unknown_retailer_id_is_ignored_without_creating_order(): void
    {
        $this->kirim($this->payload('wamid.X', 'TIDAK-ADA'))->assertOk();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_text_message_with_menu_name_creates_order(): void
    {
        $this->kirim($this->payloadText('2 Milo Es'))->assertOk();

        $order = Order::query()->where('sumber_pesanan', 'whatsapp')->firstOrFail();
        $this->assertSame('QRIS', $order->metode_pembayaran);
        $this->assertSame('menunggu_konfirmasi_admin', $order->status_pembayaran);
        $this->assertSame(8, Menu::query()->where('kode', 'MIN009')->value('stok'));
    }

    public function test_text_message_with_unknown_menu_is_ignored(): void
    {
        $this->kirim($this->payloadText('2 Es Teh Ajaib'))->assertOk();

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, Menu::query()->where('kode', 'MIN009')->value('stok'));
    }
}
