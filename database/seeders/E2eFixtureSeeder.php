<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Topping;
use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;
use RuntimeException;

class E2eFixtureSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureE2eDatabase();
        $this->seedCashier();
        $this->seedMenu();
        $this->seedToppings();
    }

    private function seedCashier(): void
    {
        $email = config('e2e.accounts.kasir.email');
        $password = config('e2e.accounts.kasir.password');

        if (! is_string($email) || ! str_ends_with($email, '@example.invalid')
            || ! is_string($password) || $password === '') {
            throw new RuntimeException('Konfigurasi akun Kasir E2E tidak valid.');
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Akun Kasir E2E',
                'password' => $password,
                'role' => 'kasir',
            ],
        );
    }

    private function seedMenu(): void
    {
        $code = config('e2e.menu.code');
        $name = config('e2e.menu.name');
        $category = config('e2e.menu.category');
        $price = config('e2e.menu.price');
        $unit = config('e2e.menu.unit');
        $stock = config('e2e.menu.stock');

        if (! is_string($code) || ! str_starts_with($code, 'E2E')
            || ! is_string($name) || $name === ''
            || ! is_string($category) || $category === ''
            || ! is_int($price) || $price < 1
            || ! is_string($unit) || $unit === ''
            || ! is_int($stock) || $stock < 1) {
            throw new RuntimeException('Konfigurasi menu E2E tidak valid.');
        }

        Menu::query()->updateOrCreate(
            ['kode' => $code],
            [
                'nama_menu' => $name,
                'kategori' => $category,
                'harga' => $price,
                'satuan' => $unit,
                'tersedia' => true,
                'stok' => $stock,
            ],
        );
    }

    private function seedToppings(): void
    {
        $stocked = config('e2e.toppings.stocked');
        $unstocked = config('e2e.toppings.unstocked');
        $stockedName = $stocked['name'] ?? null;
        $stockedPrice = $stocked['price'] ?? null;
        $stockedAmount = $stocked['stock'] ?? null;
        $unstockedName = $unstocked['name'] ?? null;
        $unstockedPrice = $unstocked['price'] ?? null;

        if (! is_string($stockedName) || ! str_starts_with($stockedName, 'E2E ')
            || strlen($stockedName) > 255
            || ! is_int($stockedPrice) || $stockedPrice < 0 || $stockedPrice > 9999999999
            || ! is_int($stockedAmount) || $stockedAmount < 1 || $stockedAmount > 4294967295
            || ! is_string($unstockedName) || ! str_starts_with($unstockedName, 'E2E ')
            || strlen($unstockedName) > 255 || $unstockedName === $stockedName
            || ! is_int($unstockedPrice) || $unstockedPrice < 0 || $unstockedPrice > 9999999999) {
            throw new RuntimeException('Konfigurasi fixture topping E2E tidak valid.');
        }

        Topping::query()->updateOrCreate(
            ['nama' => $stockedName],
            [
                'harga' => $stockedPrice,
                'aktif' => true,
                'pakai_stok' => true,
                'stok' => $stockedAmount,
            ],
        );

        Topping::query()->updateOrCreate(
            ['nama' => $unstockedName],
            [
                'harga' => $unstockedPrice,
                'aktif' => true,
                'pakai_stok' => false,
                'stok' => null,
            ],
        );
    }

    private function ensureE2eDatabase(): void
    {
        if (! app()->environment('e2e')
            || config('database.default') !== 'mysql'
            || filled(config('database.connections.mysql.url'))
            || config('database.connections.mysql.host') !== 'mysql-pesanan'
            || config('database.connections.mysql.database') !== 'pesanan_e2e') {
            throw new LogicException('Seeder fixture hanya boleh dijalankan pada database Pesanan E2E.');
        }
    }
}
