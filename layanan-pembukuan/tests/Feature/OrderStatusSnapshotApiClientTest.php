<?php

namespace Tests\Feature;

use App\Exceptions\OrderSnapshotApiException;
use App\Services\OrderStatusSnapshotApiClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class OrderStatusSnapshotApiClientTest extends TestCase
{
    private const TOKEN_URL = 'http://keycloak.test/realms/seblak-internal/protocol/openid-connect/token';

    private const SNAPSHOT_URL = 'http://pesanan.test/api/v1/internal/pesanan/status-snapshot';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'order_status_snapshot.token_url' => self::TOKEN_URL,
            'order_status_snapshot.client_id' => 'layanan-pembukuan',
            'order_status_snapshot.client_secret' => 'fake-client-secret-for-test',
            'order_status_snapshot.scope' => 'pesanan:status',
            'order_status_snapshot.snapshot_url' => self::SNAPSHOT_URL,
            'order_status_snapshot.connect_timeout' => 3,
            'order_status_snapshot.timeout' => 10,
            'order_status_snapshot.page_size' => 500,
        ]);
    }

    public function test_requests_a_client_credentials_token_and_fetches_all_pages_from_page_one(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN_URL => Http::response(['access_token' => 'fake-access-token', 'token_type' => 'Bearer', 'expires_in' => 300]),
            self::SNAPSHOT_URL.'*' => Http::sequence()
                ->push($this->page([1, 500], 500, true), 200)
                ->push($this->page([501], null, false), 200),
        ]);

        $client = app(OrderStatusSnapshotApiClient::class);
        $snapshot = $client->fetchAll();

        $this->assertSame(1, $snapshot['schema_version']);
        $this->assertSame('2026-11-14T00:00:00Z', $snapshot['exported_at']);
        $this->assertSame([1, 500, 501], array_column($snapshot['orders'], 'order_id'));
        $this->assertSame(2, $client->pagesFetched());
        Http::assertSentCount(3);
        Http::assertSent(fn ($request): bool => $request->url() === self::TOKEN_URL
            && $request['grant_type'] === 'client_credentials'
            && $request['scope'] === 'pesanan:status'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('layanan-pembukuan:fake-client-secret-for-test')));
        Http::assertSent(fn ($request): bool => $request->url() === self::SNAPSHOT_URL.'?limit=500'
            && $request->hasHeader('Authorization', 'Bearer fake-access-token'));
        Http::assertSent(fn ($request): bool => $request->url() === self::SNAPSHOT_URL.'?limit=500&after_order_id=500');
    }

    public function test_waits_for_retry_after_when_snapshot_api_returns_429(): void
    {
        Sleep::fake();
        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN_URL => Http::response(['access_token' => 'fake-access-token', 'token_type' => 'Bearer']),
            self::SNAPSHOT_URL.'*' => Http::sequence()
                ->push(['message' => 'rate limited'], 429, ['Retry-After' => '2'])
                ->push($this->page([], null, false), 200),
        ]);

        $snapshot = app(OrderStatusSnapshotApiClient::class)->fetchAll();

        $this->assertSame([], $snapshot['orders']);
        Sleep::assertSleptTimes(1);
        Http::assertSentCount(3);
    }

    public function test_rejects_repeated_cursor_before_an_infinite_page_loop(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN_URL => Http::response(['access_token' => 'fake-access-token', 'token_type' => 'Bearer']),
            self::SNAPSHOT_URL.'*' => Http::response($this->page([500], 500, true), 200),
        ]);

        try {
            app(OrderStatusSnapshotApiClient::class)->fetchAll();
            $this->fail('Expected invalid pagination to fail.');
        } catch (OrderSnapshotApiException $exception) {
            $this->assertSame('Cursor halaman snapshot tidak valid atau tidak bergerak maju.', $exception->getMessage());
        }

        Http::assertSentCount(3);
    }

    /**
     * @param  list<int>  $orderIds
     * @return array<string, mixed>
     */
    private function page(array $orderIds, ?int $nextCursor, bool $hasMore): array
    {
        return [
            'schema_version' => 1,
            'exported_at' => '2026-11-14T00:00:00Z',
            'orders' => array_map(fn (int $orderId): array => [
                'order_id' => $orderId,
                'order_created_event_id' => 'event-'.$orderId,
                'status' => 'diterima',
                'alasan_pembatalan' => null,
                'sumber_pesanan' => 'lokal',
                'status_updated_at' => '2026-11-14T00:00:00Z',
            ], $orderIds),
            'pagination' => ['limit' => 500, 'next_cursor' => $nextCursor, 'has_more' => $hasMore],
        ];
    }
}
