<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Administrateur',
            'email' => 'admin@fintrack.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Validateur
        User::create([
            'name' => 'Jean Validateur',
            'email' => 'validateur@fintrack.com',
            'password' => Hash::make('password'),
            'role' => 'validateur',
        ]);

        // Émetteur 1
        User::create([
            'name' => 'Marie Émetteur',
            'email' => 'emetteur1@fintrack.com',
            'password' => Hash::make('password'),
            'role' => 'emetteur',
        ]);

        // Émetteur 2
        User::create([
            'name' => 'Pierre Émetteur',
            'email' => 'emetteur2@fintrack.com',
            'password' => Hash::make('password'),
            'role' => 'emetteur',
        ]);
    }
}
