<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteKasir extends Command
{
    protected $signature = 'kasir:promosikan {email : Email akun pegawai yang akan diberi role kasir}';

    protected $description = 'Memberi role kasir kepada akun pegawai yang sudah ada setelah konfirmasi';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Akun dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        if ($user->role === 'kasir') {
            $this->info('Akun tersebut sudah memiliki role kasir.');

            return self::SUCCESS;
        }

        if (! $this->confirm("Jadikan {$user->email} sebagai kasir?", false)) {
            $this->info('Perubahan dibatalkan.');

            return self::SUCCESS;
        }

        $user->forceFill(['role' => 'kasir'])->save();

        $this->info('Role akun berhasil diubah menjadi kasir.');

        return self::SUCCESS;
    }
}
