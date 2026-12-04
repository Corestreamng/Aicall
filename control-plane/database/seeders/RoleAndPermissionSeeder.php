<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Permissions
        $permissions = [
            'manage tenants',
            'manage users',
            'manage principals',
            'manage knowledge',
            'approve knowledge',
            'verify consent',
            'manage campaigns',
            'start campaigns',
            'view live calls',
            'manage dnc',
            'view escalations',
            'run evaluations',
            'manage settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Roles
        $superAdmin = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->givePermissionTo(Permission::all());

        $tenantAdmin = Role::firstOrCreate(['name' => 'tenant-admin', 'guard_name' => 'web']);
        $tenantAdmin->givePermissionTo([
            'manage users',
            'manage principals',
            'manage knowledge',
            'manage campaigns',
            'start campaigns',
            'view live calls',
            'manage dnc',
            'view escalations',
            'run evaluations',
        ]);

        $complianceOfficer = Role::firstOrCreate(['name' => 'compliance-officer', 'guard_name' => 'web']);
        $complianceOfficer->givePermissionTo([
            'approve knowledge',
            'verify consent',
            'manage dnc',
            'view live calls',
            'view escalations',
            'run evaluations',
        ]);

        $campaignManager = Role::firstOrCreate(['name' => 'campaign-manager', 'guard_name' => 'web']);
        $campaignManager->givePermissionTo([
            'manage campaigns',
            'start campaigns',
            'view live calls',
            'view escalations',
        ]);

        // Default Tenant
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'default-campaign'],
            [
                'name' => 'Executive Campaign Office',
                'status' => 'active',
                'settings' => ['timezone' => 'Africa/Lagos'],
            ]
        );

        // Default Super Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@platform.test'],
            [
                'name' => 'System Administrator',
                'tenant_id' => $tenant->id,
                'password' => Hash::make('Secret123!Safe'),
                'status' => 'active',
            ]
        );
        $admin->assignRole($superAdmin);

        // Compliance Officer User
        $officer = User::firstOrCreate(
            ['email' => 'compliance@platform.test'],
            [
                'name' => 'Chief Compliance Officer',
                'tenant_id' => $tenant->id,
                'password' => Hash::make('Secret123!Safe'),
                'status' => 'active',
            ]
        );
        $officer->assignRole($complianceOfficer);
    }
}
