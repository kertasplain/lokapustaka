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
            'admin-bidang.manage',
            'roles.manage',
            'users.manage',
            'settings.manage',
            'perpustakaan.view-any',
            'perpustakaan.view-own',
            'perpustakaan.create',
            'perpustakaan.update-own',
            'perpustakaan.update-any',
            'perpustakaan.delete',
            'perpustakaan.verify',
            'perpustakaan.badge',
            'perpustakaan.override',
            'kunjungan.manage-own',
            'kunjungan.manage-any',
            'dashboard.view-global',
            'dashboard.view-bidang',
            'event.manage',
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

        $adminBidangRole = Role::firstOrCreate([
            'name' => UserRole::AdminBidangPerpustakaan->value,
            'guard_name' => 'web',
        ]);
        $adminBidangRole->syncPermissions([
            'perpustakaan.view-any',
            'perpustakaan.verify',
            'perpustakaan.badge',
            'dashboard.view-bidang',
        ]);

        $pustakawanRole = Role::firstOrCreate([
            'name' => UserRole::Pustakawan->value,
            'guard_name' => 'web',
        ]);
        $pustakawanRole->syncPermissions([
            'event.manage',
        ]);

        $mitraRole = Role::firstOrCreate([
            'name' => UserRole::Mitra->value,
            'guard_name' => 'web',
        ]);
        $mitraRole->syncPermissions([
            'perpustakaan.view-own',
            'perpustakaan.create',
            'perpustakaan.update-own',
            'kunjungan.manage-own',
        ]);

        $magelangId = Kabupaten::query()->where('kode', '3308')->value('id');

        $superadmin = User::updateOrCreate(
            ['email' => 'superadmin@sitemo.test'],
            [
                'name' => 'Superadmin DISPUSPA Magelang',
                'password' => 'password',
                'role' => UserRole::Superadmin,
                'kabupaten_id' => $magelangId,
            ],
        );
        $superadmin->forceFill(['email_verified_at' => now()])->save();
        $superadmin->syncRoles([$superadminRole]);

        $adminBidang = User::updateOrCreate(
            ['email' => 'bidang.perpustakaan@sitemo.test'],
            [
                'name' => 'Admin Bidang Perpustakaan',
                'password' => 'password',
                'role' => UserRole::AdminBidangPerpustakaan,
                'kabupaten_id' => $magelangId,
            ],
        );
        $adminBidang->forceFill(['email_verified_at' => now()])->save();
        $adminBidang->syncRoles([$adminBidangRole]);

        $pustakawan = User::updateOrCreate(
            ['email' => 'pustakawan@sitemo.test'],
            [
                'name' => 'Pustakawan DISPUSPA Magelang',
                'password' => 'password',
                'role' => UserRole::Pustakawan,
                'kabupaten_id' => $magelangId,
            ],
        );
        $pustakawan->forceFill(['email_verified_at' => now()])->save();
        $pustakawan->syncRoles([$pustakawanRole]);

        $mitra = User::updateOrCreate(
            ['email' => 'mitra@sitemo.test'],
            [
                'name' => 'Mitra Perpustakaan Magelang',
                'password' => 'password',
                'role' => UserRole::Mitra,
                'kabupaten_id' => $magelangId,
            ],
        );
        $mitra->forceFill(['email_verified_at' => now()])->save();
        $mitra->syncRoles([$mitraRole]);
    }
}
