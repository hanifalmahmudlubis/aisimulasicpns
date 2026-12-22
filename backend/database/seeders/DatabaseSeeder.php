<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, CatalogSeeder::class, PastYearPackageSeeder::class, QuestionSeeder::class]);

        if (app()->isLocal()) {
            foreach (['peserta' => 'Rani Lestari', 'editor' => 'Dimas Pratama', 'peninjau' => 'Sari Wulandari', 'admin' => 'Admin Kisi'] as $role => $name) {
                User::firstOrCreate(['email' => "$role@contoh.test"], ['name' => $name, 'password' => 'password'])->syncRoles($role);
            }
        }
    }
}
