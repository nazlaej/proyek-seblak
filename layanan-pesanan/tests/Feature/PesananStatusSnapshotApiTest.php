<?php

namespace Tests\Feature;

use App\Models\Order;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class PesananStatusSnapshotApiTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUER = 'https://keycloak.test/realms/seblak';

    private const JWKS_URL = 'https://keycloak.test/realms/seblak/protocol/openid-connect/certs';

    private const AUDIENCE = 'layanan-pesanan';

    private const KID = 'test-rsa-key';

    private string $privateKey;

    /** @var array<string, mixed> */
    private array $jwks;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->privateKey, $jwk] = $this->createRsaKeyPair(self::KID);
        $this->jwks = ['keys' => [$jwk]];

        config([
            'oidc.issuer' => self::ISSUER,
            'oidc.audience' => self::AUDIENCE,
            'oidc.jwks_url' => self::JWKS_URL,
            'oidc.allowed_clients' => ['layanan-pembukuan', 'client-lain'],
            'oidc.jwks_cache_seconds' => 300,
            'oidc.jwks_timeout' => 3,
        ]);

        Http::preventStrayRequests();
        Http::fake([self::JWKS_URL => fn () => Http::response($this->jwks, 200)]);
    }

    public function test_returns_401_when_bearer_token_is_missing(): void
    {
        $this->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer');
    }

    public function test_returns_401_when_signature_is_invalid(): void
    {
        $segments = explode('.', $this->token());
        $segments[2][0] = $segments[2][0] === 'A' ? 'B' : 'A';

        $this->withToken(implode('.', $segments))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer error="invalid_token"');
    }

    public function test_returns_401_when_token_is_expired(): void
    {
        $this->withToken($this->token(['exp' => time() - 1]))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertUnauthorized();
    }

    public function test_returns_401_when_issuer_does_not_match_configuration(): void
    {
        $this->withToken($this->token(['iss' => 'https://issuer.invalid/realm']))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertUnauthorized();
    }

    public function test_returns_401_when_audience_does_not_match_configuration(): void
    {
        $this->withToken($this->token(['aud' => ['other-service']]))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertUnauthorized();
    }

    public function test_returns_401_when_kid_is_not_present_in_jwks(): void
    {
        $this->withToken($this->token([], 'unknown-kid'))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertUnauthorized();
    }

    public function test_returns_401_when_token_uses_an_algorithm_other_than_rs256(): void
    {
        $token = JWT::encode($this->claims(), str_repeat('test-hmac-secret', 4), 'HS256', self::KID);

        $this->withToken($token)
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertUnauthorized();
    }

    public function test_returns_401_when_expiration_claim_is_missing(): void
    {
        $this->withToken($this->token(['exp' => null]))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertUnauthorized();
    }

    public function test_returns_401_when_not_before_claim_is_in_the_future(): void
    {
        $this->withToken($this->token(['nbf' => time() + 60]))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertUnauthorized();
    }

    public function test_returns_403_with_insufficient_scope_when_required_scope_is_missing(): void
    {
        $this->withToken($this->token(['scope' => 'menu:baca']))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertForbidden()
            ->assertJsonPath('error', 'insufficient_scope')
            ->assertJsonPath('scope', 'pesanan:status')
            ->assertHeader('WWW-Authenticate', 'Bearer error="insufficient_scope", scope="pesanan:status"');
    }

    public function test_returns_403_when_verified_client_is_not_allowlisted(): void
    {
        $this->withToken($this->token(['azp' => 'client-tidak-diizinkan']))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertForbidden()
            ->assertJsonPath('error', 'client_not_allowed');
    }

    public function test_returns_snapshot_envelope_when_token_is_valid(): void
    {
        $this->withToken($this->token())
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertOk()
            ->assertJsonPath('schema_version', 1)
            ->assertJsonPath('orders', [])
            ->assertJsonPath('pagination.limit', 100)
            ->assertJsonPath('pagination.next_cursor', null)
            ->assertJsonPath('pagination.has_more', false);
    }

    public function test_returns_422_when_query_parameters_are_out_of_range(): void
    {
        $this->withToken($this->token())
            ->getJson('/api/v1/internal/pesanan/status-snapshot?limit=501&after_order_id=-1')
            ->assertUnprocessable()
            ->assertJsonPath('status', 422);
    }

    public function test_endpoint_paginates_snapshot_using_the_page_cursor(): void
    {
        $firstOrder = $this->createOrder('Pelanggan satu');
        $secondOrder = $this->createOrder('Pelanggan dua');
        $token = $this->token();

        $firstPage = $this->withToken($token)
            ->getJson('/api/v1/internal/pesanan/status-snapshot?limit=1')
            ->assertOk()
            ->assertJsonPath('orders.0.order_id', $firstOrder->id)
            ->assertJsonPath('pagination.has_more', true);

        $this->withToken($token)
            ->getJson('/api/v1/internal/pesanan/status-snapshot?limit=1&after_order_id='.$firstPage->json('pagination.next_cursor'))
            ->assertOk()
            ->assertJsonPath('orders.0.order_id', $secondOrder->id)
            ->assertJsonPath('pagination.has_more', false);
    }

    public function test_rate_limit_returns_429_and_is_isolated_per_verified_client(): void
    {
        $clientAToken = $this->token(['azp' => 'layanan-pembukuan']);

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->withToken($clientAToken)
                ->getJson('/api/v1/internal/pesanan/status-snapshot')
                ->assertOk();
        }

        $this->withToken($clientAToken)
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');

        $this->withToken($this->token(['azp' => 'client-lain']))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertOk();
    }

    public function test_refreshes_jwks_when_a_rotated_kid_is_not_in_the_cached_key_set(): void
    {
        $this->withToken($this->token())
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertOk();

        [$rotatedPrivateKey, $rotatedJwk] = $this->createRsaKeyPair('rotated-key');
        $this->jwks = ['keys' => [$rotatedJwk]];

        $this->withToken($this->token([], 'rotated-key', $rotatedPrivateKey))
            ->getJson('/api/v1/internal/pesanan/status-snapshot')
            ->assertOk();

        Http::assertSentCount(2);
    }

    /** @return array<string, mixed> */
    private function claims(array $overrides = []): array
    {
        return array_merge([
            'iss' => self::ISSUER,
            'aud' => [self::AUDIENCE],
            'azp' => 'layanan-pembukuan',
            'scope' => 'pesanan:status',
            'iat' => time() - 1,
            'exp' => time() + 300,
        ], $overrides);
    }

    private function token(array $overrides = [], ?string $kid = null, ?string $privateKey = null): string
    {
        return JWT::encode(
            $this->claims($overrides),
            $privateKey ?? $this->privateKey,
            'RS256',
            $kid ?? self::KID,
        );
    }

    private function createOrder(string $customerName): Order
    {
        return Order::query()->create([
            'nama_pelanggan' => $customerName,
            'nama_menu' => 'Seblak test',
            'jumlah' => 1,
            'harga' => 12000,
            'total_harga' => 12000,
            'status' => 'diterima',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'lokal',
        ]);
    }

    /** @return array{0: string, 1: array<string, string>} */
    private function createRsaKeyPair(string $kid): array
    {
        $key = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        if ($key === false || ! openssl_pkey_export($key, $privateKey)) {
            throw new RuntimeException('RSA test key could not be generated.');
        }

        $details = openssl_pkey_get_details($key);
        if (! is_array($details) || ! is_array($details['rsa'] ?? null)) {
            throw new RuntimeException('RSA test key details are unavailable.');
        }

        return [
            $privateKey,
            [
                'kty' => 'RSA',
                'use' => 'sig',
                'alg' => 'RS256',
                'kid' => $kid,
                'n' => $this->base64UrlEncode($details['rsa']['n']),
                'e' => $this->base64UrlEncode($details['rsa']['e']),
            ],
        ];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
