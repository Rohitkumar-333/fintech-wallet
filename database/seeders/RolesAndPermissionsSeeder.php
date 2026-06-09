<?php

namespace Database\Seeders;

use App\Modules\Auth\Enums\PermissionName;
use App\Modules\Auth\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'api';

        foreach (PermissionName::cases() as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission->value,
                'guard_name' => $guard,
            ]);
        }

        $userRole = Role::query()->firstOrCreate([
            'name' => RoleName::User->value,
            'guard_name' => $guard,
        ]);

        $userRole->syncPermissions([
            PermissionName::WalletsView->value,
            PermissionName::WalletsTopup->value,
            PermissionName::WalletsViewLedger->value,
            PermissionName::OrdersCreate->value,
            PermissionName::OrdersView->value,
            PermissionName::WithdrawalsCreate->value,
            PermissionName::WithdrawalsView->value,
        ]);

        $adminRole = Role::query()->firstOrCreate([
            'name' => RoleName::Admin->value,
            'guard_name' => $guard,
        ]);

        $adminRole->syncPermissions(
            collect(PermissionName::cases())->map->value->all()
        );
    }
}
