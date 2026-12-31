<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\User;
use App\Models\Userkaryawan;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SpvQrScannerPermissionSeeder extends Seeder
{
    /**
     * Grant presensi.qr_scanner permission to Admin roles and SPV/Supervisor accounts.
     */
    public function run(): void
    {
        $group = \App\Models\Permission_group::where('name', 'Presensi')->first();
        $groupId = $group ? $group->id : 1;

        $permission = Permission::firstOrCreate(
            ['name' => 'presensi.qr_scanner', 'guard_name' => 'web'],
            ['id_permission_group' => $groupId]
        );

        // 1. Grant to super admin & admin roles (if present)
        $adminRoles = Role::whereIn('name', ['super admin', 'admin'])->get();
        foreach ($adminRoles as $role) {
            if (!$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }

        // 2. Grant directly to User accounts whose linked Karyawan has SPV / Supervisor jabatan
        $spvNiks = Karyawan::join('jabatan', 'karyawan.kode_jabatan', '=', 'jabatan.kode_jabatan')
            ->where(function ($q) {
                $q->where('jabatan.nama_jabatan', 'like', '%SPV%')
                  ->orWhere('jabatan.nama_jabatan', 'like', '%SUPERVISOR%');
            })
            ->pluck('karyawan.nik');

        if ($spvNiks->isNotEmpty()) {
            $userIds = Userkaryawan::whereIn('nik', $spvNiks)->pluck('id_user');
            $spvUsers = User::whereIn('id', $userIds)->get();
            foreach ($spvUsers as $spvUser) {
                if (!$spvUser->hasPermissionTo($permission)) {
                    $spvUser->givePermissionTo($permission);
                }
            }
        }
    }
}
