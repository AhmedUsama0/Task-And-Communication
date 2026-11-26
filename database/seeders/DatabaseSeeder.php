<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            ['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada.lovelace@example.com'],
            ['first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'grace.hopper@example.com'],
            ['first_name' => 'Katherine', 'last_name' => 'Johnson', 'email' => 'katherine.johnson@example.com'],
            ['first_name' => 'Alan', 'last_name' => 'Turing', 'email' => 'alan.turing@example.com'],
            ['first_name' => 'Margaret', 'last_name' => 'Hamilton', 'email' => 'margaret.hamilton@example.com'],
        ] as $userData) {
            User::query()->updateOrCreate(
                ['email' => $userData['email']],
                [
                    'first_name' => $userData['first_name'],
                    'last_name' => $userData['last_name'],
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                ],
            );
        }

        $this->call([
            StatusSeeder::class,
            ProjectSeeder::class,
            SprintSeeder::class,
            TaskSeeder::class,
        ]);
    }
}
