<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CashierRoleMiddlewareTest extends TestCase
{
    public function test_existing_cashier_token_is_denied_after_user_role_changes_to_customer(): void
    {
        // Keep this test focused on role authorization, independent of accumulated
        // login attempts in the shared integration test environment.
        $this->withoutMiddleware(ThrottleRequests::class);

        $connection = DB::connection();
        $connection->beginTransaction();

        try {
            $user = User::factory()->create(['role' => 'kasir']);

            $login = $this->postJson('/api/v1/kasir/login', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertOk();

            $token = $login->json('access_token');
            $this->assertIsString($token);
            $this->assertNotSame('', $token);

            $user->forceFill(['role' => 'pelanggan'])->save();

            $this->withToken($token)
                ->getJson('/api/v1/pesanan')
                ->assertForbidden()
                ->assertJsonPath('title', 'Akses ditolak');

            $this->assertDatabaseHas('users', [
                'id' => $user->id,
                'role' => 'pelanggan',
            ]);

            $user->forceFill(['role' => 'kasir'])->save();
            $this->assertDatabaseHas('users', [
                'id' => $user->id,
                'role' => 'kasir',
            ]);
        } finally {
            // Roll back the temporary account, token, and role changes without
            // running migrate:fresh against the shared integration database.
            $connection->rollBack();
        }
    }
}
