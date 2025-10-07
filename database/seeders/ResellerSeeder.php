<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ResellerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $rows = [
          [
            'name' => 'Nazir',
            'username' => 'reseller',
            'password' => bcrypt('123456'),
            'email' => 'reseller@reseller.com',
            'company_name' => 'Nazir Reseller',
            'super_reseller_id' => null,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
          ]
        ];
        DB::table('resellers')->upsert(
            $rows,
            ['username'],   // uniqueBy (composite)
            ['updated_at']                             // columns to update on conflict
        );

    }
}
