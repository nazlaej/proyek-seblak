<?php

namespace Tests\Feature;

use Tests\TestCase;

class KasirPageTest extends TestCase
{
    public function test_owner_payment_page_offers_verification_outcome_selector(): void
    {
        $this->withoutVite();
        $this->get('/admin/pembayaran')
            ->assertOk()
            ->assertSee('Hasil verifikasi pembayaran')
            ->assertSee('Berhasil')
            ->assertSee('Tidak berhasil')
            ->assertDontSee('Konfirmasi Pembayaran', false)
            ->assertDontSee('Tolak Pembayaran', false);
    }

    public function test_cashier_page_renders_catalog_cart_and_order_history(): void
    {
        $this->withoutVite();
        $response = $this->get('/kasir');

        $response->assertOk()
            ->assertSee('Katalog menu')
            ->assertSee('Keranjang')
            ->assertSee('Riwayat pesanan')
            ->assertSee('/api/v1/menu')
            ->assertSee('/api/v1/pesanan')
            ->assertDontSee('id="toppingsTab"', false)
            ->assertSee('id="logoutConfirmation"', false)
            ->assertSee('Ajukan Verifikasi Pembayaran', false)
            ->assertDontSee('id="toppingChoices"', false);
    }
}
