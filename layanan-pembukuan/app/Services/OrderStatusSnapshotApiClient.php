<?php

namespace App\Services;

use App\Exceptions\OrderSnapshotApiException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Throwable;

class OrderStatusSnapshotApiClient
{
    private const MAX_RATE_LIMIT_RETRIES = 3;

    private int $pagesFetched = 0;

    private const ORDER_FIELDS = [
        'order_id',
        'order_created_event_id',
        'status',
        'alasan_pembatalan',
        'sumber_pesanan',
        'status_updated_at',
    ];

    /**
     * Fetch every page from the beginning of a new scan and combine it into schema version 1.
     *
     * @return array{schema_version: int, exported_at: string, orders: list<array<string, mixed>>}
     */
    public function fetchAll(): array
    {
        $this->pagesFetched = 0;
        $accessToken = $this->requestAccessToken();
        $orders = [];
        $seenOrderIds = [];
        $cursor = null;
        $exportedAt = null;

        do {
            $page = $this->requestPage($accessToken, $cursor);
            $this->validatePage($page, $cursor);
            $this->pagesFetched++;

            $exportedAt ??= $page['exported_at'];
            foreach ($page['orders'] as $order) {
                if (isset($seenOrderIds[$order['order_id']])) {
                    throw new OrderSnapshotApiException(
                        'Endpoint snapshot mengembalikan order_id duplikat.',
                        stage: 'snapshot.duplicate_order',
                    );
                }

                $seenOrderIds[$order['order_id']] = true;
                $orders[] = $order;
            }

            $hasMore = $page['pagination']['has_more'];
            $cursor = $hasMore ? $page['pagination']['next_cursor'] : null;
        } while ($hasMore);

        return [
            'schema_version' => 1,
            'exported_at' => $exportedAt ?? now()->toISOString(),
            'orders' => $orders,
        ];
    }

    public function pagesFetched(): int
    {
        return $this->pagesFetched;
    }

    private function requestAccessToken(): string
    {
        $tokenUrl = config('order_status_snapshot.token_url');
        $clientId = config('order_status_snapshot.client_id');
        $clientSecret = config('order_status_snapshot.client_secret');
        $scope = config('order_status_snapshot.scope');

        if (! is_string($tokenUrl) || filter_var($tokenUrl, FILTER_VALIDATE_URL) === false
            || ! is_string($clientId) || $clientId === ''
            || ! is_string($clientSecret) || $clientSecret === ''
            || ! is_string($scope) || $scope === '') {
            throw new OrderSnapshotApiException(
                'Konfigurasi OAuth client Layanan Pembukuan belum lengkap.',
                stage: 'oauth.configuration',
            );
        }

        try {
            $response = Http::acceptJson()
                ->asForm()
                ->withBasicAuth($clientId, $clientSecret)
                ->connectTimeout(max(1, (int) config('order_status_snapshot.connect_timeout', 3)))
                ->timeout(max(1, (int) config('order_status_snapshot.timeout', 10)))
                ->withOptions(['allow_redirects' => false])
                ->post($tokenUrl, [
                    'grant_type' => 'client_credentials',
                    'scope' => $scope,
                ]);
        } catch (Throwable $exception) {
            throw new OrderSnapshotApiException(
                'Keycloak tidak dapat dihubungi untuk menerbitkan token.',
                stage: 'oauth.transport',
                previous: $exception,
            );
        }

        $payload = $response->successful() ? $response->json() : null;
        $accessToken = is_array($payload) ? ($payload['access_token'] ?? null) : null;
        $tokenType = is_array($payload) ? ($payload['token_type'] ?? null) : null;

        if (! is_string($accessToken) || $accessToken === ''
            || ! is_string($tokenType) || strcasecmp($tokenType, 'Bearer') !== 0) {
            throw new OrderSnapshotApiException(
                'Keycloak menolak client credentials atau mengembalikan token yang tidak valid.',
                stage: 'oauth.response',
                httpStatus: $response->status(),
            );
        }

        return $accessToken;
    }

    /** @return array<string, mixed> */
    private function requestPage(string $accessToken, ?int $cursor): array
    {
        $snapshotUrl = config('order_status_snapshot.snapshot_url');
        if (! is_string($snapshotUrl) || filter_var($snapshotUrl, FILTER_VALIDATE_URL) === false) {
            throw new OrderSnapshotApiException(
                'URL endpoint snapshot Layanan Pesanan belum dikonfigurasi.',
                stage: 'snapshot.configuration',
            );
        }

        $pageSize = (int) config('order_status_snapshot.page_size', 500);
        if ($pageSize < 1 || $pageSize > 500) {
            throw new OrderSnapshotApiException(
                'Ukuran halaman snapshot harus berada di antara 1 dan 500.',
                stage: 'snapshot.configuration',
            );
        }

        for ($attempt = 0; $attempt <= self::MAX_RATE_LIMIT_RETRIES; $attempt++) {
            try {
                $response = Http::acceptJson()
                    ->withToken($accessToken)
                    ->connectTimeout(max(1, (int) config('order_status_snapshot.connect_timeout', 3)))
                    ->timeout(max(1, (int) config('order_status_snapshot.timeout', 10)))
                    ->withOptions(['allow_redirects' => false])
                    ->get($snapshotUrl, array_filter([
                        'limit' => $pageSize,
                        'after_order_id' => $cursor,
                    ], fn (mixed $value): bool => $value !== null));
            } catch (Throwable $exception) {
                throw new OrderSnapshotApiException(
                    'Endpoint snapshot Layanan Pesanan tidak dapat dihubungi.',
                    stage: 'snapshot.transport',
                    previous: $exception,
                );
            }

            if ($response->status() === 429 && $attempt < self::MAX_RATE_LIMIT_RETRIES) {
                $retryAfter = $response->header('Retry-After');
                if (! is_string($retryAfter) || ! ctype_digit($retryAfter) || (int) $retryAfter < 1 || (int) $retryAfter > 120) {
                    throw new OrderSnapshotApiException(
                        'Rate limit snapshot tidak menyertakan Retry-After yang valid.',
                        stage: 'snapshot.rate_limit',
                        httpStatus: 429,
                    );
                }

                Sleep::for((int) $retryAfter)->seconds();

                continue;
            }

            if (! $response->successful()) {
                throw new OrderSnapshotApiException(
                    'Endpoint snapshot menolak permintaan.',
                    stage: 'snapshot.http',
                    httpStatus: $response->status(),
                );
            }

            $payload = $response->json();
            if (! is_array($payload)) {
                throw new OrderSnapshotApiException(
                    'Endpoint snapshot mengembalikan JSON yang tidak valid.',
                    stage: 'snapshot.json',
                    httpStatus: $response->status(),
                );
            }

            return $payload;
        }

        throw new OrderSnapshotApiException(
            'Endpoint snapshot tetap membatasi permintaan setelah beberapa kali menunggu.',
            stage: 'snapshot.rate_limit',
            httpStatus: 429,
        );
    }

    /** @param array<string, mixed> $page */
    private function validatePage(array $page, ?int $previousCursor): void
    {
        if (($page['schema_version'] ?? null) !== 1
            || ! is_string($page['exported_at'] ?? null)
            || ! is_array($page['orders'] ?? null)
            || ! is_array($page['pagination'] ?? null)
            || ($page['pagination']['limit'] ?? null) !== (int) config('order_status_snapshot.page_size', 500)
            || ! is_bool($page['pagination']['has_more'] ?? null)) {
            throw new OrderSnapshotApiException(
                'Endpoint snapshot mengembalikan envelope yang tidak sesuai schema version 1.',
                stage: 'snapshot.schema',
            );
        }

        try {
            Carbon::parse($page['exported_at']);
        } catch (Throwable $exception) {
            throw new OrderSnapshotApiException(
                'Endpoint snapshot mengembalikan exported_at yang tidak valid.',
                stage: 'snapshot.exported_at',
                previous: $exception,
            );
        }

        if (count($page['orders']) > (int) config('order_status_snapshot.page_size', 500)) {
            throw new OrderSnapshotApiException(
                'Endpoint snapshot mengembalikan lebih banyak record daripada batas halaman.',
                stage: 'snapshot.page_limit',
            );
        }

        foreach ($page['orders'] as $order) {
            if (! is_array($order) || array_diff(self::ORDER_FIELDS, array_keys($order)) !== []
                || array_diff(array_keys($order), self::ORDER_FIELDS) !== []
                || ! is_int($order['order_id']) || $order['order_id'] < 1
                || (! is_null($order['order_created_event_id']) && ! is_string($order['order_created_event_id']))
                || ! in_array($order['status'], ['diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'], true)
                || (! is_null($order['alasan_pembatalan']) && ! is_string($order['alasan_pembatalan']))
                || ! in_array($order['sumber_pesanan'], ['lokal', 'whatsapp', 'gofood'], true)
                || ! is_string($order['status_updated_at']) || trim($order['status_updated_at']) === '') {
                throw new OrderSnapshotApiException(
                    'Endpoint snapshot mengembalikan record pesanan yang tidak valid.',
                    stage: 'snapshot.record',
                );
            }
        }

        $hasMore = $page['pagination']['has_more'];
        $nextCursor = $page['pagination']['next_cursor'] ?? null;
        if ($hasMore) {
            $lastOrderId = $page['orders'] === [] ? null : $page['orders'][array_key_last($page['orders'])]['order_id'];
            if (! is_int($nextCursor) || $nextCursor < 1 || $nextCursor <= ($previousCursor ?? 0)
                || $lastOrderId !== $nextCursor) {
                throw new OrderSnapshotApiException(
                    'Cursor halaman snapshot tidak valid atau tidak bergerak maju.',
                    stage: 'snapshot.pagination',
                );
            }
        } elseif ($nextCursor !== null) {
            throw new OrderSnapshotApiException(
                'Halaman terakhir snapshot harus memiliki next_cursor null.',
                stage: 'snapshot.pagination',
            );
        }
    }
}
