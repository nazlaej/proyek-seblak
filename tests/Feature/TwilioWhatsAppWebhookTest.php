<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwilioWhatsAppWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-auth-token';

    protected function setUp(): void
    {
        parent::setUp();
        config(['twilio.auth_token' => self::TOKEN]);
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

    /** @return array<string, string> */
    private function params(string $body = '2 Milo Es', string $sid = 'SM123', string $profile = 'PAK RIZKI'): array
    {
        return [
            'MessageSid' => $sid,
            'AccountSid' => 'AC123',
            'From' => 'whatsapp:+62812',
            'To' => 'whatsapp:+17372508034',
            'ProfileName' => $profile,
            'WaId' => '62812',
            'Body' => $body,
            'NumMedia' => '0',
        ];
    }

    /** @param array<string, string> $params */
    private function kirim(array $params, string $token = self::TOKEN)
    {
        $data = (string) (config('twilio.webhook_url') ?: url('/api/v1/webhook/twilio'));
        ksort($params);

        foreach ($params as $key => $value) {
            $data .= $key.$value;
        }

        $signature = base64_encode(hash_hmac('sha1', $data, $token, true));

        return $this->call('POST', '/api/v1/webhook/twilio', $params, [], [], [
            'HTTP_X_TWILIO_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            'HTTP_ACCEPT' => 'application/json',
        ]);
    }

    public function test_valid_signature_creates_qris_order_awaiting_owner_confirmation(): void
    {
        $this->kirim($this->params())->assertOk();

        $order = Order::query()->where('sumber_pesanan', 'whatsapp')->firstOrFail();
        $this->assertSame('QRIS', $order->metode_pembayaran);
        $this->assertSame('menunggu_konfirmasi_admin', $order->status_pembayaran);
        $this->assertSame('PAK RIZKI', $order->nama_pelanggan);
        $this->assertSame(8, Menu::query()->where('kode', 'MIN009')->value('stok'));
        $this->assertDatabaseCount('outbox_messages', 0);
    }

    public function test_invalid_signature_is_rejected_without_creating_order(): void
    {
        $this->kirim($this->params(), 'token-salah')->assertUnauthorized();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_duplicate_message_sid_does_not_create_second_order_or_decrement_stock_twice(): void
    {
        $this->kirim($this->params())->assertOk();
        $this->kirim($this->params())->assertOk();

        $this->assertSame(1, Order::query()->where('sumber_pesanan', 'whatsapp')->count());
        $this->assertSame(8, Menu::query()->where('kode', 'MIN009')->value('stok'));
    }

    public function test_unknown_menu_is_ignored_without_creating_order(): void
    {
        $this->kirim($this->params('2 Es Teh Ajaib'))->assertOk();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_plain_text_without_items_is_ignored(): void
    {
        $this->kirim($this->params('halo pesan seblak'))->assertOk();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_missing_auth_token_rejects_request(): void
    {
        config(['twilio.auth_token' => '']);
        $this->kirim($this->params())->assertUnauthorized();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_signature_uses_configured_public_webhook_url(): void
    {
        config(['twilio.webhook_url' => 'https://demo.example.com/api/v1/webhook/twilio']);

        $this->kirim($this->params())->assertOk();
        $this->assertSame(1, Order::query()->where('sumber_pesanan', 'whatsapp')->count());
    }
}
