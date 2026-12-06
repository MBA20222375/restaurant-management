<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    /**
     * Demo staff accounts, one for each role. Password: password
     */
    public function run(): void
    {
        $staff = [
            ['name' => 'Mohamed Amr', 'email' => 'admin@restaurant.test', 'role' => User::ROLE_ADMIN, 'phone' => '01000000001'],
            ['name' => 'Youssef Adel', 'email' => 'waiter@restaurant.test', 'role' => User::ROLE_WAITER, 'phone' => '01000000002'],
            ['name' => 'Hassan Ali', 'email' => 'waiter2@restaurant.test', 'role' => User::ROLE_WAITER, 'phone' => '01000000005'],
            ['name' => 'Mona Kamal', 'email' => 'cashier@restaurant.test', 'role' => User::ROLE_CASHIER, 'phone' => '01000000003'],
            ['name' => 'Karim Fathy', 'email' => 'kitchen@restaurant.test', 'role' => User::ROLE_KITCHEN, 'phone' => '01000000004'],
        ];

        foreach ($staff as $member) {
            User::updateOrCreate(
                ['email' => $member['email']],
                [
                    'name' => $member['name'],
                    'role' => $member['role'],
                    'phone' => $member['phone'],
                    'password' => 'password',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
