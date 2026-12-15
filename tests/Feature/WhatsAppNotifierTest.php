<?php

namespace Tests\Feature;

use App\Services\WhatsAppNotifier;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppNotifierTest extends TestCase
{
    public function test_it_sends_text_message_to_graph_api(): void
    {
        config(['whatsapp.access_token' => 'token-uji', 'whatsapp.phone_number_id' => '1555', 'whatsapp.graph_version' => 'v21.0']);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.OUT']]], 200)]);

        $sent = app(WhatsAppNotifier::class)->send('62812', 'Pesanan Anda diterima Dapur.');

        $this->assertTrue($sent);
        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://graph.facebook.com/v21.0/1555/messages'
                && $request->hasHeader('Authorization', 'Bearer token-uji')
                && $request['to'] === '62812'
                && $request['type'] === 'text'
                && $request['text']['body'] === 'Pesanan Anda diterima Dapur.';
        });
    }

    public function test_it_skips_when_credentials_are_missing(): void
    {
        config(['whatsapp.access_token' => null, 'whatsapp.phone_number_id' => null]);
        Http::fake();

        $this->assertFalse(app(WhatsAppNotifier::class)->send('62812', 'Halo'));
        Http::assertNothingSent();
    }

    public function test_it_returns_false_when_graph_api_fails(): void
    {
        config(['whatsapp.access_token' => 'token-uji', 'whatsapp.phone_number_id' => '1555']);
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'invalid']], 401)]);

        $this->assertFalse(app(WhatsAppNotifier::class)->send('62812', 'Halo'));
    }
}
