<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // These hashes are the local-only demo accounts used by Stage 1.
        foreach ([
            'john' => '$2y$12$hoeZX8iT0atExsMx2kSGieed2mFx0sQkn0npJlYSGxL0cloQDEFu6',
            'admin' => '$2y$12$CObnk0SUPBzqFXPKOfO/WOdQnP16n.F3yDrA6NUxd2FPq3JTX/Vrm',
        ] as $username => $passwordHash) {
            if (! User::where('username', $username)->exists()) {
                User::query()->insert([
                    'username' => $username,
                    'name' => $username,
                    'email' => $username.'@example.invalid',
                    'password' => $passwordHash,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
