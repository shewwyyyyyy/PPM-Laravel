<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure unique emails
        $password = Hash::make('sdca2025');

        $users = [
            [ 'first_name' => 'Alice', 'last_name' => 'Anderson', 'email' => 'alice.student@example.com', 'role' => 'student' ],
            [ 'first_name' => 'Bob', 'last_name' => 'Brown', 'email' => 'bob.student@example.com', 'role' => 'student' ],
            [ 'first_name' => 'Rita', 'last_name' => 'Rescuer', 'email' => 'rita.rescuer@example.com', 'role' => 'rescuer' ],
            [ 'first_name' => 'Ryan', 'last_name' => 'Responder', 'email' => 'ryan.rescuer@example.com', 'role' => 'rescuer' ],
            [ 'first_name' => 'Adam', 'last_name' => 'Admin', 'email' => 'admin1@example.com', 'role' => 'admin' ],
            [ 'first_name' => 'Ava', 'last_name' => 'Admin', 'email' => 'admin2@example.com', 'role' => 'admin' ],
        ];

        foreach ($users as $u) {
            $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $name,
                    'first_name' => $u['first_name'],
                    'last_name' => $u['last_name'],
                    'password' => $password,
                    'role' => $u['role'],
                    'status' => 'active',
                    'must_change_password' => false,
                    'require_otp' => false,
                ]
            );
        }
    }
}
