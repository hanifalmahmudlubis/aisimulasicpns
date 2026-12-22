<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public const PERMISSIONS = [
        'questions.view', 'questions.manage', 'questions.generate', 'questions.review',
        'catalog.manage', 'sessions.monitor', 'results.view', 'reports.view',
        'users.manage', 'settings.manage', 'audit.view',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Editor sengaja tidak bisa menerbitkan soalnya sendiri.
        Role::findOrCreate('peserta', 'web');
        Role::findOrCreate('editor', 'web')->syncPermissions(['questions.view', 'questions.manage', 'questions.generate']);
        Role::findOrCreate('peninjau', 'web')->syncPermissions(['questions.view', 'questions.review']);
        Role::findOrCreate('admin', 'web')->syncPermissions(self::PERMISSIONS);
    }
}
