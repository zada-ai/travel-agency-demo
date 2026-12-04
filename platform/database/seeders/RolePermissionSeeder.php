<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Module.action permissions. Keep granular so staff roles can be scoped.
        $modules = [
            'dashboard', 'users', 'staff', 'roles',
            'flights', 'hotels', 'cars', 'tours',
            'hajj', 'umrah', 'ziyarah', 'packages',
            'visa', 'bookings', 'payments', 'refunds',
            'invoices', 'commissions', 'markups', 'reports',
            'content', 'pages', 'menus', 'banners',
            'settings', 'api_credentials', 'notifications', 'audit_logs',
            'providers',
        ];
        $actions = ['view', 'create', 'update', 'delete'];

        $all = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $name = "{$module}.{$action}";
                Permission::findOrCreate($name, 'web');
                $all[] = $name;
            }
        }
        // Special workflow permissions
        foreach (['visa.review', 'packages.approve', 'refunds.process', 'payments.verify'] as $name) {
            Permission::findOrCreate($name, 'web');
            $all[] = $name;
        }

        // Roles
        $superAdmin = Role::findOrCreate('super_admin', 'web'); // gets everything via Gate::before
        $admin = Role::findOrCreate('admin', 'web');
        $staff = Role::findOrCreate('staff', 'web');
        Role::findOrCreate('agent', 'web');       // reserved for future B2B
        Role::findOrCreate('customer', 'web');     // default customer role

        // Admin: everything except destructive settings/api by default — give all for now.
        $admin->syncPermissions($all);

        // Staff: operational subset (no settings/api/roles/delete-users).
        $staffPerms = collect($all)->filter(function ($p) {
            if (str_starts_with($p, 'settings') || str_starts_with($p, 'api_credentials') || str_starts_with($p, 'roles')) {
                return false;
            }
            return true;
        })->all();
        $staff->syncPermissions($staffPerms);

        $this->command?->info('Roles & permissions seeded: ' . count($all) . ' permissions.');
    }
}
