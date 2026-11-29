<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KasirAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_login_and_receive_limited_token(): void
    {
        User::factory()->create(['email' => 'kasir@example.test', 'password' => Hash::make('secret123'), 'role' => 'kasir']);
        $login = $this->postJson('/api/v1/kasir/login', ['email' => 'kasir@example.test', 'password' => 'secret123'])->assertOk()->assertJsonPath('token_type', 'Bearer')->assertJsonStructure(['access_token', 'user' => ['id', 'email']]);
        $this->withToken($login->json('access_token'))->getJson('/api/v1/pesanan')->assertOk()->assertJsonPath('data', []);
    }

    public function test_non_cashier_cannot_login_and_cashier_endpoints_require_authentication(): void
    {
        User::factory()->create(['email' => 'user@example.test', 'password' => Hash::make('secret123'), 'role' => 'pelanggan']);
        $this->postJson('/api/v1/kasir/login', ['email' => 'user@example.test', 'password' => 'secret123'])->assertUnauthorized();
        $this->getJson('/api/v1/pesanan')->assertUnauthorized();
        $this->postJson('/api/v1/pesanan/1/perubahan-status', ['status' => 'dimasak'])->assertUnauthorized();
        $ordinaryUser = User::query()->where('email', 'user@example.test')->firstOrFail();
        $ordinaryToken = $ordinaryUser->createToken('ordinary', ['profile:read'])->plainTextToken;
        $this->withToken($ordinaryToken)->getJson('/api/v1/pesanan')->assertForbidden();
    }
}
