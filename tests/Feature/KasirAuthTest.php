<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\KasirAuthController;
use App\Models\Menu;
use App\Models\User;
use App\Services\OrderPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KasirAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_login_and_receive_limited_token(): void
    {
        User::factory()->create(['email' => 'kasir@example.test', 'password' => Hash::make('secret123'), 'role' => 'kasir']);
        $login = $this->postJson('/api/v1/kasir/login', ['email' => 'kasir@example.test', 'password' => 'secret123'])->assertOk()->assertJsonPath('token_type', 'Bearer')->assertJsonStructure(['access_token', 'user' => ['id', 'email']]);
        $token = $login->json('access_token');
        $this->withToken($token)->getJson('/api/v1/pesanan')->assertOk()->assertJsonPath('data', []);
        $this->withToken($token)->postJson('/api/v1/kasir/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/pesanan')->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_inactive_user_is_denied_even_with_an_existing_token(): void
    {
        $user = User::factory()->create(['email' => 'disabled-token@example.test', 'role' => 'kasir']);
        $token = $user->createToken('test', ['kasir']);
        Event::listen('eloquent.retrieved: '.User::class, function (User $retrievedUser) use ($user): void {
            if ($retrievedUser->is($user)) {
                $retrievedUser->setAttribute('is_active', false);
            }
        });

        $this->withToken($token->plainTextToken)->getJson('/api/v1/pesanan')->assertForbidden();
    }

    public function test_shared_auth_login_rejects_inactive_identity(): void
    {
        config([
            'shared_auth.enabled' => true,
            'database.connections.auth' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('auth');

        Schema::connection('auth')->create('users', function ($table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active');
            $table->timestamps();
        });
        DB::connection('auth')->table('users')->insert([
            'name' => 'Inactive Shared User',
            'email' => 'inactive-shared@example.test',
            'password' => Hash::make('secret123'),
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Route::post('/_test/shared-auth/login', [KasirAuthController::class, 'login']);

        $this->postJson('/_test/shared-auth/login', [
            'email' => 'inactive-shared@example.test',
            'password' => 'secret123',
        ])->assertUnauthorized();
    }

    public function test_menu_catalog_includes_existing_unavailable_records_without_changing_database_values(): void
    {
        Menu::create([
            'kode' => 'CAT001',
            'nama_menu' => 'Menu Katalog Tes',
            'kategori' => 'makanan',
            'harga' => 12500,
            'satuan' => 'porsi',
            'tersedia' => false,
            'stok' => 0,
        ]);

        $this->getJson('/api/v1/menu')
            ->assertOk()
            ->assertJsonPath('data.0.kode', 'CAT001')
            ->assertJsonPath('data.0.nama_menu', 'Menu Katalog Tes')
            ->assertJsonPath('data.0.kategori', 'makanan')
            ->assertJsonPath('data.0.harga', '12500.00')
            ->assertJsonPath('data.0.tersedia', false);

        $this->assertDatabaseHas('menus', [
            'kode' => 'CAT001',
            'nama_menu' => 'Menu Katalog Tes',
            'kategori' => 'makanan',
            'harga' => 12500,
            'tersedia' => false,
        ]);
    }

    public function test_cashier_token_can_create_an_order(): void
    {
        User::factory()->create(['email' => 'kasir-checkout@example.test', 'password' => Hash::make('secret123'), 'role' => 'kasir']);
        $login = $this->postJson('/api/v1/kasir/login', ['email' => 'kasir-checkout@example.test', 'password' => 'secret123'])->assertOk();
        $token = $login->json('access_token');

        Menu::create([
            'kode' => 'AUTH001',
            'nama_menu' => 'Menu Otorisasi',
            'kategori' => 'makanan',
            'harga' => 5000,
            'satuan' => 'porsi',
            'tersedia' => true,
            'stok' => 5,
        ]);
        $this->mock(OrderPublisher::class, fn ($mock) => $mock->shouldReceive('publish')->once()->andReturn(true));

        $this->withToken($token)->postJson('/api/v1/pesanan', [
            'nama_pelanggan' => 'Pelanggan Tes',
            'items' => [['kode_menu' => 'AUTH001', 'jumlah' => 1]],
        ], ['Idempotency-Key' => '1b931f30-d1f8-44a3-a427-b4ba9b14d309'])->assertCreated();
    }

    public function test_non_cashier_cannot_login_and_cashier_endpoints_require_authentication(): void
    {
        User::factory()->create(['email' => 'user@example.test', 'password' => Hash::make('secret123'), 'role' => 'pelanggan']);
        $this->postJson('/api/v1/kasir/login', ['email' => 'user@example.test', 'password' => 'secret123'])->assertUnauthorized();
        $this->getJson('/api/v1/pesanan')->assertUnauthorized();
        $checkoutPayload = ['nama_pelanggan' => 'Test', 'items' => [['kode_menu' => 'TEST001', 'jumlah' => 1]]];
        $this->postJson('/api/v1/pesanan', $checkoutPayload)->assertUnauthorized();
        $this->postJson('/api/v1/pesanan/1/perubahan-status', ['status' => 'dimasak'])->assertUnauthorized();
        $ordinaryUser = User::query()->where('email', 'user@example.test')->firstOrFail();
        $ordinaryToken = $ordinaryUser->createToken('ordinary', ['profile:read'])->plainTextToken;
        $this->withToken($ordinaryToken)->getJson('/api/v1/pesanan')->assertForbidden();
        $this->withToken($ordinaryToken)->postJson('/api/v1/pesanan', $checkoutPayload)->assertForbidden();
    }
}
