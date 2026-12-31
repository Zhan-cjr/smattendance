<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\PermissionGroup;
use Spatie\Permission\Models\Role;

class QrScannerPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Use existing 'Presensi' permission group if available
        $group = \App\Models\Permission_group::where('name', 'Presensi')->first();
        $groupId = $group ? $group->id : 1;

        $permission = Permission::firstOrCreate(
            ['name' => 'presensi.qr_scanner', 'guard_name' => 'web'],
            ['id_permission_group' => $groupId]
        );

        $superAdmin = Role::where('name', 'super admin')->first();
        if ($superAdmin && !$superAdmin->hasPermissionTo($permission)) {
            $superAdmin->givePermissionTo($permission);
        }
    }
}
