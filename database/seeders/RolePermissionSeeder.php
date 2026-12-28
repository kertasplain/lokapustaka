<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Kabupaten;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'master.manage',
            'admin-kabupaten.manage',
            'perpustakaan.view-any',
            'perpustakaan.view-own',
            'perpustakaan.create',
            'perpustakaan.update-own',
            'perpustakaan.delete',
            'perpustakaan.verify',
            'perpustakaan.override',
            'dashboard.view-global',
            'dashboard.view-kabupaten',
            'laporan.export',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superadminRole = Role::firstOrCreate([
            'name' => UserRole::Superadmin->value,
            'guard_name' => 'web',
        ]);
        $superadminRole->syncPermissions($permissions);

        $adminKabupatenRole = Role::firstOrCreate([
            'name' => UserRole::AdminKabupaten->value,
            'guard_name' => 'web',
        ]);
        $adminKabupatenRole->syncPermissions([
            'perpustakaan.view-any',
            'perpustakaan.verify',
            'dashboard.view-kabupaten',
        ]);

        $mitraRole = Role::firstOrCreate([
            'name' => UserRole::Mitra->value,
            'guard_name' => 'web',
        ]);
        $mitraRole->syncPermissions([
            'perpustakaan.view-own',
            'perpustakaan.create',
            'perpustakaan.update-own',
        ]);

        $defaultKabupatenId = Kabupaten::query()->where('kode', '3273')->value('id')
            ?? Kabupaten::query()->value('id');

        $superadmin = User::updateOrCreate(
            ['email' => 'superadmin@sitemo.test'],
            [
                'name' => 'Superadmin Pusat',
                'password' => 'password',
                'email_verified_at' => now(),
                'role' => UserRole::Superadmin,
                'kabupaten_id' => null,
            ],
        );
        $superadmin->syncRoles([$superadminRole]);

        $adminKabupaten = User::updateOrCreate(
            ['email' => 'admin.kabupaten@sitemo.test'],
            [
                'name' => 'Admin Kota Bandung',
                'password' => 'password',
                'email_verified_at' => now(),
                'role' => UserRole::AdminKabupaten,
                'kabupaten_id' => $defaultKabupatenId,
            ],
        );
        $adminKabupaten->syncRoles([$adminKabupatenRole]);

        $mitra = User::updateOrCreate(
            ['email' => 'mitra@sitemo.test'],
            [
                'name' => 'Mitra Perpustakaan',
                'password' => 'password',
                'email_verified_at' => now(),
                'role' => UserRole::Mitra,
                'kabupaten_id' => null,
            ],
        );
        $mitra->syncRoles([$mitraRole]);
    }
}
