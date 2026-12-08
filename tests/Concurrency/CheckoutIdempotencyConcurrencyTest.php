<?php

namespace Tests\Concurrency;

use App\Models\Menu;
use App\Models\OutboxMessage;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Process;

final class CheckoutIdempotencyConcurrencyTest extends TestCase
{
    public function test_two_simultaneous_checkouts_with_the_same_key_create_one_order_and_one_outbox(): void
    {
        $this->assertDedicatedDatabaseTarget();
        $this->assertConcurrencySchemaIsReady();

        $menu = Menu::query()->create([
            'kode' => 'CC'.Str::upper(Str::random(10)),
            'nama_menu' => 'Menu Concurrency Test',
            'kategori' => 'makanan',
            'harga' => 3000,
            'satuan' => 'porsi',
            'tersedia' => true,
            'stok' => 10,
        ]);
        $cashier = User::factory()->create([
            'role' => 'kasir',
        ]);
        $plainTextToken = $cashier->createToken('concurrency-test', ['kasir'])->plainTextToken;
        $idempotencyKey = (string) Str::uuid();
        $payload = [
            'nama_pelanggan' => 'Pelanggan Uji Konkurensi',
            'metode_pembayaran' => 'tunai',
            'items' => [
                ['kode_menu' => $menu->kode, 'jumlah' => 2],
            ],
        ];
        $barrierDirectory = sys_get_temp_dir().'/seblak-checkout-concurrency-'.Str::random(20);

        $this->assertTrue(mkdir($barrierDirectory, 0700, true));

        $processes = [];
        $releaseFile = $barrierDirectory.'/release';

        try {
            $workerProgram = <<<'PHP'
require getcwd().'/vendor/autoload.php';
require getcwd().'/tests/Concurrency/CheckoutIdempotencyConcurrencyTest.php';

$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$app = require getcwd().'/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

foreach ($app->make(\Illuminate\Routing\Router::class)->getRoutes() as $route) {
    if ($route->uri() === 'api/v1/pesanan' && in_array('POST', $route->methods(), true)) {
        $route->middleware(\Tests\Concurrency\CheckoutStartBarrier::class);
        break;
    }
}

$app->instance(\App\Services\OrderPublisher::class, new class extends \App\Services\OrderPublisher {
    public function publish(\App\Models\OutboxMessage $outboxMessage): bool
    {
        return true;
    }
});

$request = \Illuminate\Http\Request::create(
    '/api/v1/pesanan',
    'POST',
    [],
    [],
    [],
    ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'],
    json_encode($input['payload'], JSON_THROW_ON_ERROR),
);
$request->headers->set('Authorization', 'Bearer '.$input['token']);
$request->headers->set('Idempotency-Key', $input['idempotency_key']);

$response = $kernel->handle($request);
$body = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
echo json_encode(['status' => $response->getStatusCode(), 'body' => $body], JSON_THROW_ON_ERROR);
$kernel->terminate($request, $response);
PHP;

            $inheritedEnvironment = getenv();
            if (! is_array($inheritedEnvironment)) {
                $inheritedEnvironment = [];
            }

            for ($workerId = 1; $workerId <= 2; $workerId++) {
                $environment = array_merge($inheritedEnvironment, [
                    'APP_ENV' => 'testing',
                    'DB_CONNECTION' => 'mysql',
                    'DB_HOST' => 'mysql',
                    'DB_PORT' => '3306',
                    'DB_DATABASE' => 'seblak_pesanan_concurrency_test',
                    'DB_USERNAME' => 'seblak_concurrency',
                    'DB_PASSWORD' => (string) config('database.connections.mysql.password'),
                    'DB_URL' => '',
                    'DB_SOCKET' => '',
                    'CONCURRENCY_BARRIER_DIR' => $barrierDirectory,
                    'CONCURRENCY_WORKER_ID' => (string) $workerId,
                ]);
                $workerInput = json_encode([
                    'token' => $plainTextToken,
                    'idempotency_key' => $idempotencyKey,
                    'payload' => $payload,
                ], JSON_THROW_ON_ERROR);
                $process = new Process(
                    [PHP_BINARY, '-r', $workerProgram],
                    base_path(),
                    $environment,
                    $workerInput,
                    60,
                );
                $process->start();
                $processes[] = $process;
            }

            $readyFiles = [
                $barrierDirectory.'/ready-1',
                $barrierDirectory.'/ready-2',
            ];
            $readyDeadline = microtime(true) + 20;

            while (! is_file($readyFiles[0]) || ! is_file($readyFiles[1])) {
                foreach ($processes as $process) {
                    if (! $process->isRunning()) {
                        self::fail('A checkout worker exited before reaching the synchronization barrier.');
                    }
                }

                if (microtime(true) >= $readyDeadline) {
                    self::fail('Both checkout workers did not reach the synchronization barrier in time.');
                }

                usleep(10_000);
            }

            $this->assertNotFalse(touch($releaseFile));

            $responses = [];
            foreach ($processes as $process) {
                $process->wait();
                $this->assertSame(0, $process->getExitCode(), 'A checkout worker failed.');
                $responses[] = json_decode(trim($process->getOutput()), true, 512, JSON_THROW_ON_ERROR);
            }
        } finally {
            if (! is_file($releaseFile)) {
                touch($releaseFile);
            }

            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }

            foreach (glob($barrierDirectory.'/*') ?: [] as $barrierFile) {
                unlink($barrierFile);
            }
            rmdir($barrierDirectory);
        }

        $statuses = array_column($responses, 'status');
        sort($statuses);
        $this->assertSame([200, 201], $statuses);

        $orderIds = array_map(static fn (array $response): int => (int) $response['body']['data']['id'], $responses);
        $this->assertSame($orderIds[0], $orderIds[1]);

        $order = DB::table('orders')
            ->where('sumber_pesanan', 'lokal')
            ->where('external_order_id', $idempotencyKey)
            ->sole();
        $this->assertSame($orderIds[0], (int) $order->id);
        $this->assertSame(1, DB::table('orders')
            ->where('sumber_pesanan', 'lokal')
            ->where('external_order_id', $idempotencyKey)
            ->count());
        $this->assertSame(8, (int) Menu::query()->findOrFail($menu->id)->stok);
        $this->assertSame(1, DB::table('order_items')->where('order_id', $order->id)->count());
        $this->assertSame(2, (int) DB::table('order_items')->where('order_id', $order->id)->sum('jumlah'));
        $this->assertSame(1, OutboxMessage::query()
            ->where('aggregate_type', 'order')
            ->where('aggregate_id', (string) $order->id)
            ->where('event_name', 'order.created')
            ->count());
    }

    private function assertDedicatedDatabaseTarget(): void
    {
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('mysql', config('database.connections.mysql.host'));
        $this->assertSame('3306', (string) config('database.connections.mysql.port'));
        $this->assertSame('seblak_pesanan_concurrency_test', DB::connection()->getDatabaseName());

        $server = DB::selectOne('SELECT DATABASE() AS database_name, @@port AS port');
        $this->assertSame('seblak_pesanan_concurrency_test', $server->database_name);
        $this->assertSame(3306, (int) $server->port);
    }

    private function assertConcurrencySchemaIsReady(): void
    {
        foreach (['menus', 'users', 'personal_access_tokens', 'orders', 'order_items', 'outbox_messages'] as $table) {
            $this->assertTrue(Schema::hasTable($table), 'Required concurrency test table is missing: '.$table);
        }

        foreach (['sumber_pesanan', 'external_order_id', 'external_payload_hash'] as $column) {
            $this->assertTrue(Schema::hasColumn('orders', $column), 'Required idempotency column is missing: '.$column);
        }

        $indexes = DB::select(
            'SELECT NON_UNIQUE AS non_unique, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS indexed_columns FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? GROUP BY INDEX_NAME, NON_UNIQUE',
            ['orders', 'orders_source_external_id_unique'],
        );
        $this->assertCount(1, $indexes);
        $this->assertSame(0, (int) $indexes[0]->non_unique);
        $this->assertSame('sumber_pesanan,external_order_id', $indexes[0]->indexed_columns);
    }
}

final class CheckoutStartBarrier
{
    public function handle(Request $request, Closure $next): Response
    {
        $directory = (string) getenv('CONCURRENCY_BARRIER_DIR');
        $workerId = (string) getenv('CONCURRENCY_WORKER_ID');
        if ($directory === '' || ! in_array($workerId, ['1', '2'], true)) {
            return response()->json(['message' => 'Checkout concurrency barrier is not configured.'], 503);
        }

        file_put_contents($directory.'/ready-'.$workerId, 'ready', LOCK_EX);
        $releaseFile = $directory.'/release';
        $deadline = microtime(true) + 20;

        while (! is_file($releaseFile)) {
            if (microtime(true) >= $deadline) {
                return response()->json(['message' => 'Checkout concurrency barrier timed out.'], 503);
            }

            usleep(10_000);
        }

        return $next($request);
    }
}
