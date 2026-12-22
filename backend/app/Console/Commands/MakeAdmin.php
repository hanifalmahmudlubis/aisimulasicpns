<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'user:make-admin {email}';

    protected $description = 'Menjadikan pengguna terdaftar sebagai admin';

    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));

        if (! $user) {
            $this->error('Pengguna tidak ditemukan. Daftarkan akunnya lebih dulu lewat halaman pendaftaran.');

            return self::FAILURE;
        }

        $user->syncRoles('admin');
        $this->info("$user->email sekarang admin.");

        return self::SUCCESS;
    }
}
