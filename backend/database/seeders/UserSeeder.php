<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Dua akun demo FlipPlay: satu pengguna dan satu akun Creator Studio.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Adit',
                'email' => 'adit@flipmail.id',
                'plan' => User::PLAN_FREE,
                'role' => User::ROLE_USER,
            ],
            [
                'name' => 'Bowo',
                'email' => 'bowo@flipmail.id',
                'plan' => User::PLAN_FREE,
                'role' => User::ROLE_CREATOR,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'plan' => $user['plan'],
                    'role' => $user['role'],
                    'password' => Hash::make('password'),
                ]
            );
        }
    }
}
