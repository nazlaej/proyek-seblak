<?php

namespace Tests\Feature;

use App\Pembukuan\ReconcileJournalStatuses as Reconciler;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PDOException;
use Tests\TestCase;

class ReconcileJournalStatusesFromApiTest extends TestCase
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
            'logging.default' => 'null',
        ]);
    }

    public function test_api_command_defaults_to_dry_run(): void
    {
        $orders = [[
            'order_id' => 992,
            'order_created_event_id' => 'api-dry-run-event-992',
            'status' => 'diterima',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'lokal',
            'status_updated_at' => '2026-11-14T00:00:00Z',
        ]];

        $this->mock(Reconciler::class, function ($reconciler) use ($orders): void {
            $reconciler->shouldReceive('reconcile')
                ->once()
                ->with($orders, false)
                ->andReturn(['updated' => 1, 'unchanged' => 0, 'stale' => 0, 'journal_missing' => 0]);
        });

        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN_URL => Http::response(['access_token' => 'fake-access-token', 'token_type' => 'Bearer']),
            self::SNAPSHOT_URL.'*' => Http::response([
                'schema_version' => 1,
                'exported_at' => '2026-11-14T00:00:00Z',
                'orders' => $orders,
                'pagination' => ['limit' => 500, 'next_cursor' => null, 'has_more' => false],
            ], 200),
        ]);

        $this->artisan('pembukuan:rekonsiliasi-status-api')
            ->expectsOutputToContain('Snapshot API tervalidasi: 1 halaman, 1 record.')
            ->expectsOutputToContain('Dry-run API selesai; database tidak diubah.')
            ->assertExitCode(0);

        Http::assertSentCount(2);
    }

    public function test_oauth_failure_reports_stage_and_http_status_without_printing_response_body(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN_URL => Http::response([
                'error' => 'invalid_client',
                'error_description' => 'do-not-print-this-secret',
            ], 401),
        ]);
        Log::spy();

        $this->assertSame(1, Artisan::call('pembukuan:rekonsiliasi-status-api'));
        $output = Artisan::output();
        $this->assertStringContainsString('oauth.response', $output);
        $this->assertStringContainsString('HTTP 401', $output);
        $this->assertStringNotContainsString('do-not-print-this-secret', $output);

        Http::assertSentCount(1);
        Log::shouldHaveReceived('log')->once();
    }

    public function test_snapshot_failure_reports_http_status_without_printing_response_body(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN_URL => Http::response(['access_token' => 'fake-access-token', 'token_type' => 'Bearer']),
            self::SNAPSHOT_URL.'*' => Http::response([
                'detail' => 'private-order-detail-must-not-be-printed',
            ], 403),
        ]);
        Log::spy();

        $this->assertSame(1, Artisan::call('pembukuan:rekonsiliasi-status-api'));
        $output = Artisan::output();
        $this->assertStringContainsString('snapshot.http', $output);
        $this->assertStringContainsString('HTTP 403', $output);
        $this->assertStringNotContainsString('private-order-detail-must-not-be-printed', $output);

        Http::assertSentCount(2);
        Log::shouldHaveReceived('log')->once();
    }

    public function test_database_failure_reports_exception_type_without_printing_exception_message(): void
    {
        $this->mock(Reconciler::class, function ($reconciler): void {
            $reconciler->shouldReceive('reconcile')
                ->once()
                ->andThrow(new PDOException('private-customer-value-must-not-be-printed', 77));
        });

        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN_URL => Http::response(['access_token' => 'fake-access-token', 'token_type' => 'Bearer']),
            self::SNAPSHOT_URL.'*' => Http::response([
                'schema_version' => 1,
                'exported_at' => '2026-11-14T00:00:00Z',
                'orders' => [],
                'pagination' => ['limit' => 500, 'next_cursor' => null, 'has_more' => false],
            ], 200),
        ]);
        Log::spy();

        $this->assertSame(1, Artisan::call('pembukuan:rekonsiliasi-status-api'));
        $output = Artisan::output();
        $this->assertStringContainsString('reconciliation.database', $output);
        $this->assertStringContainsString('PDOException', $output);
        $this->assertStringNotContainsString('private-customer-value-must-not-be-printed', $output);

        Http::assertSentCount(2);
        Log::shouldHaveReceived('log')->once();
    }

    public function test_api_command_passes_complete_snapshot_to_existing_reconciler(): void
    {
        $orders = [[
            'order_id' => 991,
            'order_created_event_id' => 'api-reconcile-event-991',
            'status' => 'selesai',
            'alasan_pembatalan' => null,
            'sumber_pesanan' => 'whatsapp',
            'status_updated_at' => '2026-11-14T00:00:00Z',
        ]];

        $this->mock(Reconciler::class, function ($reconciler) use ($orders): void {
            $reconciler->shouldReceive('reconcile')
                ->once()
                ->with($orders, true)
                ->andReturn(['updated' => 1, 'unchanged' => 0, 'stale' => 0, 'journal_missing' => 0]);
        });

        Http::preventStrayRequests();
        Http::fake([
            self::TOKEN_URL => Http::response(['access_token' => 'fake-access-token', 'token_type' => 'Bearer']),
            self::SNAPSHOT_URL.'*' => Http::response([
                'schema_version' => 1,
                'exported_at' => '2026-11-14T00:00:00Z',
                'orders' => $orders,
                'pagination' => ['limit' => 500, 'next_cursor' => null, 'has_more' => false],
            ], 200),
        ]);

        $this->artisan('pembukuan:rekonsiliasi-status-api --apply')->assertExitCode(0);

        Http::assertSentCount(2);
    }
}
