<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\AntrianDapur;
use Tests\TestCase;

class DapurDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_lists_orders_without_exposing_customer_names(): void
    {
        AntrianDapur::query()->create([
            'order_id' => 701,
            'nama_pelanggan' => 'Nama Pelanggan Privat',
            'detail_item' => [['nama_menu' => 'Seblak Ceker', 'jumlah' => 2]],
            'status' => 'menunggu',
        ]);

        $this->get('/?status=menunggu')
            ->assertOk()
            ->assertSee('Pesanan #701')
            ->assertSee('Seblak Ceker')
            ->assertSee('× 2')
            ->assertDontSee('Nama Pelanggan Privat');
    }

    public function test_dashboard_status_filter_returns_an_empty_state_when_no_orders_match(): void
    {
        AntrianDapur::query()->create([
            'order_id' => 702,
            'nama_pelanggan' => 'Privat',
            'detail_item' => [],
            'status' => 'menunggu',
        ]);

        $this->get('/?status=siap')
            ->assertOk()
            ->assertSee('Belum ada pesanan untuk filter ini.')
            ->assertDontSee('Pesanan #702');
    }
}
