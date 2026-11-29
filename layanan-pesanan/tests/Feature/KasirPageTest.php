<?php

namespace Tests\Feature;

use Tests\TestCase;

class KasirPageTest extends TestCase
{
    public function test_cashier_page_renders_catalog_cart_and_order_history(): void
    {
        $this->withoutVite();
        $response = $this->get('/kasir');

        $response->assertOk()
            ->assertSee('Katalog menu')
            ->assertSee('Keranjang')
            ->assertSee('Riwayat pesanan')
            ->assertSee('/api/v1/menu')
            ->assertSee('/api/v1/pesanan');
    }
}
