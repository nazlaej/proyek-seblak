<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\SharedAuthController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DapurAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dapur_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'role' => 'dapur',
            'email' => 'kitchen@example.test',
            'password' => 'secret-password',
        ]);

        $this->post(route('dapur.login.store'), [
            'email' => 'kitchen@example.test',
            'password' => 'secret-password',
        ])->assertRedirect(route('dapur.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('dapur.logout'))->assertRedirect(route('dapur.login'));
        $this->assertGuest();
    }

    public function test_non_kitchen_user_cannot_log_in_to_dapur(): void
    {
        User::factory()->create([
            'role' => 'kasir',
            'email' => 'cashier@example.test',
            'password' => 'secret-password',
        ]);

        $this->from(route('dapur.login'))
            ->post(route('dapur.login.store'), [
                'email' => 'cashier@example.test',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('dapur.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_kitchen_user_cannot_log_in_to_dapur(): void
    {
        $user = User::factory()->make([
            'role' => 'dapur',
            'email' => 'inactive-kitchen@example.test',
        ]);
        $user->setAttribute('is_active', false);

        Auth::shouldReceive('userResolver')->andReturn(static fn (?string $guard = null): User => $user);
        Auth::shouldReceive('attempt')->once()->andReturnTrue();
        Auth::shouldReceive('logout')->once();

        $this->from(route('dapur.login'))
            ->withSession(['before_login' => 'present'])
            ->post(route('dapur.login.store'), [
                'email' => 'inactive-kitchen@example.test',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('dapur.login'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('before_login');

    }

    public function test_active_kitchen_user_can_log_in_to_dapur(): void
    {
        $user = User::factory()->make([
            'role' => 'dapur',
            'email' => 'active-kitchen@example.test',
        ]);
        $user->setAttribute('is_active', true);

        Auth::shouldReceive('userResolver')->andReturn(static fn (?string $guard = null): User => $user);
        Auth::shouldReceive('attempt')->once()->andReturnTrue();
        Auth::shouldNotReceive('logout');

        $this->post(route('dapur.login.store'), [
            'email' => 'active-kitchen@example.test',
            'password' => 'secret-password',
        ])->assertRedirect(route('dapur.dashboard'));

    }

    public function test_unauthenticated_dashboard_request_redirects_to_dapur_login(): void
    {
        $this->get(route('dapur.dashboard'))
            ->assertRedirect(route('dapur.login'));
    }

    public function test_inactive_user_with_existing_session_is_denied_but_can_log_out(): void
    {
        $user = User::factory()->create(['role' => 'dapur', 'email' => 'disabled-session@example.test']);
        $user->setAttribute('is_active', false);
        $user->syncOriginalAttribute('is_active');

        $this->actingAs($user)
            ->get('/')
            ->assertForbidden();

        $this->post('/logout')->assertRedirect(route('dapur.login'));
        $this->assertGuest();
    }

    public function test_active_and_inactive_bearer_tokens_are_checked_and_revoked_tokens_are_rejected(): void
    {
        Route::get('/_test/dapur-auth', static fn () => response()->json(['ok' => true]))
            ->middleware(['auth:sanctum', 'active', 'kitchen.role']);

        $activeUser = User::factory()->create(['role' => 'dapur', 'email' => 'active-token@example.test']);
        $activeToken = $activeUser->createToken('test', ['*']);
        Event::listen('eloquent.retrieved: '.User::class, function (User $retrievedUser) use ($activeUser): void {
            if ($retrievedUser->is($activeUser)) {
                $retrievedUser->setAttribute('is_active', true);
            }
        });
        $this->withToken($activeToken->plainTextToken)->getJson('/_test/dapur-auth')->assertOk();
        $this->app['auth']->forgetGuards();

        $inactiveUser = User::factory()->create(['role' => 'dapur', 'email' => 'disabled-token@example.test']);
        $inactiveToken = $inactiveUser->createToken('test', ['*']);
        Event::listen('eloquent.retrieved: '.User::class, function (User $retrievedUser) use ($inactiveUser): void {
            if ($retrievedUser->is($inactiveUser)) {
                $retrievedUser->setAttribute('is_active', false);
            }
        });
        $this->withToken($inactiveToken->plainTextToken)->getJson('/_test/dapur-auth')->assertForbidden();

        $activeToken->accessToken->delete();
        $this->app['auth']->forgetGuards();
        $this->withToken($activeToken->plainTextToken)->getJson('/_test/dapur-auth')->assertUnauthorized();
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
            'password' => bcrypt('secret-password'),
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Route::post('/_test/shared-auth/login', [SharedAuthController::class, 'login']);

        $this->postJson('/_test/shared-auth/login', [
            'email' => 'inactive-shared@example.test',
            'password' => 'secret-password',
        ])->assertUnauthorized();
    }

    public function test_active_user_with_wrong_role_is_denied_from_protected_session_route(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kasir']))
            ->get('/')
            ->assertForbidden();
    }
}
