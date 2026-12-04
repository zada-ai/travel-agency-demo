<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AgencySeeder::class,
            RolePermissionSeeder::class,
            SuperAdminSeeder::class,
            CountrySeeder::class,
        ]);

        // Demo catalog + per-role demo logins only outside production.
        if (! app()->environment('production')) {
            $this->call(DemoCatalogSeeder::class);
            $this->call(DemoUsersSeeder::class);
        }
    }
}
