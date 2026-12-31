<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('users')->insert([
            'name' => 'admin',
            'is_admin' => 1,
            'email' => 'admin@admin.com',
            'password' => Hash::make('admin'),
        ]);

        // Create a single App\Models\User instance...
        User::factory()->create([
            'is_admin' => 0,
            'password' => Hash::make('admin'),
        ]);

        // Create ten App\Models\User instances...
        User::factory()->count(10)->create([
            'password' => Hash::make('admin'),
        ]);
    }
}
