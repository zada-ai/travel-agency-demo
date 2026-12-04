<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds one demo login per role so each panel/area can be exercised in dev.
 * Dev only — DatabaseSeeder skips this in production. Passwords are intentionally
 * simple here; never ship these to a live environment.
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['admin', 'Agency Admin', 'admin.demo@example.com'],
            ['staff', 'Operations Staff', 'staff.demo@example.com'],
            ['agent', 'B2B Agent', 'agent.demo@example.com'],
            ['customer', 'Demo Customer', 'customer.demo@example.com'],
        ];

        foreach ($users as [$role, $name, $email]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'agency_id' => 1,
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ],
            );

            if (! $user->hasRole($role)) {
                $user->syncRoles([$role]);
            }

            $this->command?->info("Demo {$role}: {$email} / password");
        }
    }
}
