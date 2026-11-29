<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\KitchenTimingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KitchenTimingSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_save_and_read_status_specific_limits(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
        $csrfToken = str_repeat('c', 40);
        $settings = ['menunggu' => 15, 'diterima' => 20, 'dimasak' => null, 'siap' => 15];

        $this->withSession(['_token' => $csrfToken])
            ->putJson(route('dapur.timing.update'), ['batas_waktu_menit' => $settings], ['X-CSRF-TOKEN' => $csrfToken])
            ->assertOk()
            ->assertJsonPath('batas_waktu_menit.menunggu', 15)
            ->assertJsonPath('batas_waktu_menit.dimasak', null);

        $this->assertSame($settings, app(KitchenTimingSettings::class)->all());
        $this->getJson(route('dapur.queue'))->assertOk()->assertJsonPath('batas_waktu_menit.siap', 15);
    }

    public function test_kitchen_staff_cannot_change_owner_timing_limits(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'dapur']));
        $csrfToken = str_repeat('d', 40);

        $this->withSession(['_token' => $csrfToken])
            ->putJson(route('dapur.timing.update'), [
                'batas_waktu_menit' => ['menunggu' => 30, 'diterima' => null, 'dimasak' => null, 'siap' => null],
            ], ['X-CSRF-TOKEN' => $csrfToken])
            ->assertForbidden();

        $this->assertSame(['menunggu' => 15, 'diterima' => null, 'dimasak' => null, 'siap' => null], app(KitchenTimingSettings::class)->all());
    }

    public function test_invalid_time_limits_are_rejected_without_saving(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
        $csrfToken = str_repeat('e', 40);

        $this->withSession(['_token' => $csrfToken])
            ->putJson(route('dapur.timing.update'), [
                'batas_waktu_menit' => ['menunggu' => 0, 'diterima' => null, 'dimasak' => null, 'siap' => null],
            ], ['X-CSRF-TOKEN' => $csrfToken])
            ->assertUnprocessable();

        $this->assertSame(['menunggu' => 15, 'diterima' => null, 'dimasak' => null, 'siap' => null], app(KitchenTimingSettings::class)->all());
    }

    public function test_waiting_sla_defaults_to_fifteen_minutes_and_caps_legacy_setting_without_rewriting_it(): void
    {
        Storage::fake('local');
        $settings = app(KitchenTimingSettings::class);

        $this->assertSame(15, $settings->all()['menunggu']);

        Storage::disk('local')->put('kitchen-timing.json', json_encode([
            'menunggu' => 30,
            'diterima' => 20,
            'dimasak' => null,
            'siap' => null,
        ], JSON_THROW_ON_ERROR));

        $this->assertSame(15, $settings->all()['menunggu']);
        $this->assertSame(30, json_decode(Storage::disk('local')->get('kitchen-timing.json'), true)['menunggu']);
    }

    public function test_waiting_sla_cannot_be_cleared_or_set_above_fifteen_minutes(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
        $csrfToken = str_repeat('f', 40);

        foreach ([null, 16] as $waitingLimit) {
            $this->withSession(['_token' => $csrfToken])
                ->putJson(route('dapur.timing.update'), [
                    'batas_waktu_menit' => ['menunggu' => $waitingLimit, 'diterima' => null, 'dimasak' => null, 'siap' => null],
                ], ['X-CSRF-TOKEN' => $csrfToken])
                ->assertUnprocessable();
        }

        $this->assertSame(15, app(KitchenTimingSettings::class)->all()['menunggu']);
    }
}
