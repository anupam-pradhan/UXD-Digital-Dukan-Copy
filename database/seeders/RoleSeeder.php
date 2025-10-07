<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        Role::create(['name' => 'Super Admin', 'guard_name' => 'admin']);
        Role::create(['name' => 'Admin', 'guard_name' => 'admin']);
        Role::create(['name' => 'Support', 'guard_name' => 'admin']);

        Role::create(['name' => 'Super Reseller', 'guard_name' => 'reseller']);
        Role::create(['name' => 'Reseller', 'guard_name' => 'reseller']);

        Role::create(['name' => 'Customer', 'guard_name' => 'customer']);
    }
}
