<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateKasir extends Command
{
    protected $signature = 'kasir:buat';

    protected $description = 'Membuat akun Kasir atau Pemilik dengan input kata sandi tersembunyi';

    public function handle(): int
    {
        $role = $this->choice('Jenis akun', ['kasir', 'pemilik'], 'kasir');
        $name = $this->ask('Nama pengguna');
        $email = $this->ask('Email pengguna');
        $password = $this->secret('Kata sandi (minimal 12 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ]);

        $this->info('Akun kasir berhasil dibuat.');

        return self::SUCCESS;
    }
}
