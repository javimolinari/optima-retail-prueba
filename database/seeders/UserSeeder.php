<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local test users. The credentials are public (see the README), so this
 * seeder must never run against a real environment.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            'Lucía Ferrer' => 'lucia.ferrer@example.com',
            'Diego Navarro' => 'diego.navarro@example.com',
            'Andrés Vega' => 'andres.vega@example.com',
        ];

        foreach ($users as $name => $email) {
            User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make('incidencias-demo'),
            ]);
        }
    }
}
