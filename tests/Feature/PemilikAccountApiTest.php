<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PemilikAccountApiTest extends TestCase
{
    use RefreshDatabase;

    private function ownerToken(User $owner): string
    {
        return $owner->createToken('owner-account-test', ['kasir', 'pemilik'])->plainTextToken;
    }

    public function test_guest_is_unauthorized_from_owner_account_endpoints(): void
    {
        $this->getJson('/api/v1/pemilik/akun')->assertUnauthorized();
        $this->putJson('/api/v1/pemilik/akun/1', [
            'name' => 'Tidak Berhak',
            'email' => 'tidak-berhak@example.test',
        ])->assertUnauthorized();
    }

    public function test_cashier_is_forbidden_from_owner_account_endpoints(): void
    {
        $cashier = User::factory()->create(['role' => 'kasir']);
        $token = $cashier->createToken('cashier-test', ['kasir'])->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/pemilik/akun')->assertForbidden();
    }

    public function test_owner_lists_only_cashier_accounts_without_secrets(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $cashier = User::factory()->create([
            'role' => 'kasir',
            'name' => 'Kasir Satu',
            'email' => 'kasir-satu@example.test',
        ]);
        User::factory()->create(['role' => 'dapur', 'email' => 'dapur-akun@example.test']);

        $response = $this->withToken($this->ownerToken($owner))
            ->getJson('/api/v1/pemilik/akun')
            ->assertOk()
            ->assertJsonCount(1, 'accounts')
            ->assertJsonPath('accounts.0.id', $cashier->id)
            ->assertJsonPath('accounts.0.name', 'Kasir Satu')
            ->assertJsonPath('accounts.0.role', 'kasir')
            ->assertJsonMissingPath('accounts.0.password')
            ->assertJsonMissingPath('accounts.0.is_active');

        $this->assertStringNotContainsString($cashier->password, $response->getContent());
    }

    public function test_owner_password_reset_takes_effect_on_login_and_can_be_restored(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $cashier = User::factory()->create([
            'role' => 'kasir',
            'email' => 'kasir-reset@example.test',
            'password' => 'kata-sandi-lama-123',
        ]);
        $token = $this->ownerToken($owner);

        $this->withToken($token)->putJson("/api/v1/pemilik/akun/{$cashier->id}", [
            'name' => 'Kasir Diperbarui',
            'email' => 'kasir-reset@example.test',
            'password' => 'kata-sandi-baru-456',
        ])->assertOk()
            ->assertJsonPath('account.name', 'Kasir Diperbarui')
            ->assertJsonMissingPath('account.password');

        $this->assertTrue(Hash::check('kata-sandi-baru-456', $cashier->fresh()->password));

        $this->postJson('/api/v1/kasir/login', [
            'email' => 'kasir-reset@example.test',
            'password' => 'kata-sandi-baru-456',
        ])->assertOk();

        $this->withToken($token)->putJson("/api/v1/pemilik/akun/{$cashier->id}", [
            'name' => 'Kasir Diperbarui',
            'email' => 'kasir-reset@example.test',
            'password' => 'kata-sandi-lama-123',
        ])->assertOk();

        $this->assertTrue(Hash::check('kata-sandi-lama-123', $cashier->fresh()->password));

        $this->postJson('/api/v1/kasir/login', [
            'email' => 'kasir-reset@example.test',
            'password' => 'kata-sandi-lama-123',
        ])->assertOk();
    }

    public function test_owner_cannot_update_non_cashier_accounts(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $otherOwner = User::factory()->create(['role' => 'pemilik']);

        $this->withToken($this->ownerToken($owner))
            ->putJson("/api/v1/pemilik/akun/{$otherOwner->id}", [
                'name' => 'Diubah',
                'email' => 'diubah@example.test',
            ])->assertNotFound();
    }

    public function test_owner_account_update_validates_email_and_password(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $cashier = User::factory()->create(['role' => 'kasir', 'email' => 'kasir-validasi@example.test']);
        User::factory()->create(['role' => 'kasir', 'email' => 'kasir-lain@example.test']);
        $token = $this->ownerToken($owner);

        $this->withToken($token)->putJson("/api/v1/pemilik/akun/{$cashier->id}", [
            'name' => 'Kasir Validasi',
            'email' => 'kasir-lain@example.test',
            'password' => 'pendek',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_owner_can_deactivate_cashier_when_active_status_column_exists(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true);
        });

        $owner = User::factory()->create(['role' => 'pemilik']);
        $cashier = User::factory()->create(['role' => 'kasir']);
        $cashier->createToken('cashier-session');

        $this->withToken($this->ownerToken($owner))
            ->getJson('/api/v1/pemilik/akun')
            ->assertOk()
            ->assertJsonPath('accounts.0.is_active', true);

        $this->putJson("/api/v1/pemilik/akun/{$cashier->id}", [
            'name' => $cashier->name,
            'email' => $cashier->email,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('account.is_active', false);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $cashier->id,
        ]);
    }
}
