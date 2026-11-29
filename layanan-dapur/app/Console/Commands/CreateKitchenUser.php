<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateKitchenUser extends Command
{
    protected $signature = 'dapur:user {name} {email} {role : kasir, dapur, atau pemilik}';

    protected $description = 'Membuat akun lokal untuk layanan Dapur';

    public function handle(): int
    {
        $role = (string) $this->argument('role');
        if (! in_array($role, ['kasir', 'dapur', 'pemilik'], true)) {
            $this->error('Role harus kasir, dapur, atau pemilik.');

            return self::FAILURE;
        }
        $password = $this->secret('Kata sandi');
        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Kata sandi minimal 12 karakter.');

            return self::FAILURE;
        }
        User::query()->updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->argument('name'), 'role' => $role, 'password' => Hash::make($password)],
        );
        $this->info('Akun Dapur berhasil disimpan.');

        return self::SUCCESS;
    }
}
