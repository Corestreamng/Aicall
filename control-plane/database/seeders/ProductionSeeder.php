<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Production bootstrap: roles, the organisation (tenant), the first administrator and default settings.
 * Contains no demo principals, contacts, calls or campaigns. Safe to run on every deploy.
 *
 * Required env: ADMIN_EMAIL, ADMIN_PASSWORD. Optional: ADMIN_NAME, ORGANISATION_NAME.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $permissions = [
            'manage tenants', 'manage users', 'manage principals', 'manage knowledge', 'approve knowledge',
            'verify consent', 'manage campaigns', 'start campaigns', 'view live calls', 'manage dnc',
            'view escalations', 'run evaluations', 'manage settings',
        ];
        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web'])
            ->givePermissionTo(\Spatie\Permission\Models\Permission::all());
        foreach (['tenant-admin', 'compliance-officer', 'campaign-manager'] as $role) {
            \Spatie\Permission\Models\Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $tenant = Tenant::firstOrCreate(
            ['slug' => 'default'],
            ['name' => env('ORGANISATION_NAME', 'Corestream'), 'status' => 'active']
        );

        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if ($email && $password) {
            $admin = User::where('email', $email)->first();
            if (!$admin) {
                $admin = User::create([
                    'name' => env('ADMIN_NAME', 'Administrator'),
                    'email' => $email,
                    'password' => Hash::make($password),
                    'tenant_id' => $tenant->id,
                ]);
                $this->command?->info("Administrator created: {$email}");
            }
            if (method_exists($admin, 'assignRole') && !$admin->hasRole('super-admin')) {
                try {
                    $admin->assignRole('super-admin');
                } catch (\Throwable) {
                    // role naming differs; ignore
                }
            }
        } else {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set: no administrator created.');
        }

        SystemSetting::seedDefaultsIfEmpty();
    }
}
