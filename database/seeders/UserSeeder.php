<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //

        DB::table('users')->insert([
                'name' => "Admin",
                "username" => "admin",
                "password" => bcrypt('123456'),
                "email" => "test@test.com",
                "email_verified_at" => now(),
                'created_at' => now(),
                'updated_at' => now(),
        ]);
        $user = User::find(1);
        $user->assignRole('Super Admin');

    }
}
