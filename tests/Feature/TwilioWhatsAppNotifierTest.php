<?php

namespace Tests\Feature;

use App\Services\TwilioWhatsAppNotifier;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TwilioWhatsAppNotifierTest extends TestCase
{
    private function konfigurasi(): void
    {
        config([
            'twilio.account_sid' => 'ACuji',
            'twilio.auth_token' => 'token-uji',
            'twilio.whatsapp_from' => '+17372508034',
        ]);
    }

    public function test_it_sends_text_message_via_twilio_messages_api(): void
    {
        $this->konfigurasi();
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM.OUT'], 201)]);

        $sent = app(TwilioWhatsAppNotifier::class)->send('6285161259883', 'Pesanan Anda diterima.');

        $this->assertTrue($sent);
        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.twilio.com/2010-04-01/Accounts/ACuji/Messages.json'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('ACuji:token-uji'))
                && $request['From'] === 'whatsapp:+17372508034'
                && $request['To'] === 'whatsapp:+6285161259883'
                && $request['Body'] === 'Pesanan Anda diterima.';
        });
    }

    public function test_it_sends_template_with_content_sid_and_variables(): void
    {
        $this->konfigurasi();
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM.OUT'], 201)]);

        $sent = app(TwilioWhatsAppNotifier::class)->send('62812', '', 'HX123', ['1' => 'Warung Seblak']);

        $this->assertTrue($sent);
        Http::assertSent(fn ($request): bool => $request['ContentSid'] === 'HX123'
            && $request['ContentVariables'] === '{"1":"Warung Seblak"}'
            && ! isset($request['Body']));
    }

    public function test_it_skips_when_credentials_are_missing(): void
    {
        config(['twilio.account_sid' => null, 'twilio.auth_token' => null, 'twilio.whatsapp_from' => null]);
        Http::fake();

        $this->assertFalse(app(TwilioWhatsAppNotifier::class)->send('62812', 'Halo'));
        Http::assertNothingSent();
    }

    public function test_it_returns_false_when_twilio_api_fails(): void
    {
        $this->konfigurasi();
        Http::fake(['api.twilio.com/*' => Http::response(['message' => 'error'], 401)]);

        $this->assertFalse(app(TwilioWhatsAppNotifier::class)->send('62812', 'Halo'));
    }
}
