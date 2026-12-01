<?php

namespace Database\Seeders;

use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates disposable sample accounts for a developer's local installation.
 * It is deliberately disabled outside local environments and by default.
 */
class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || config('app.demo_accounts_enabled') !== true) {
            $this->command?->warn('Demo accounts were not created. Enable them only in a local environment.');
            return;
        }

        User::updateOrCreate(
            ['email' => 'admin@orbit.test'],
            ['name' => 'Orbit Demo Admin', 'password' => Hash::make('OrbitAdmin-Demo-2026!'), 'role' => 'super_admin', 'status' => 'active', 'email_verified_at' => now()]
        );

        User::updateOrCreate(
            ['email' => 'student@orbit.test'],
            ['name' => 'Orbit Demo Student', 'password' => Hash::make('OrbitStudent-Demo-2026!'), 'role' => 'student', 'status' => 'active', 'email_verified_at' => now()]
        );

        StaffMember::updateOrCreate(
            ['email' => 'staff@orbit.test'],
            ['name' => 'Orbit Demo Staff', 'password' => Hash::make('OrbitStaff-Demo-2026!'), 'job_title' => 'Demo Employee', 'staff_role' => 'employee', 'status' => 'active']
        );

        $this->command?->info('Local Orbit demo accounts are ready.');
    }
}
