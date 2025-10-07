<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;


class IndustriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        $rows = [
            // Retailer
            ['business_type' => 'Retailer',    'business_category' => 'Computer and Accessories',  'created_at' => $now, 'updated_at' => $now],
            ['business_type' => 'Retailer',    'business_category' => 'Mobile and Accessories',    'created_at' => $now, 'updated_at' => $now],
            ['business_type' => 'Retailer',    'business_category' => 'Cake Shop',                 'created_at' => $now, 'updated_at' => $now],
            ['business_type' => 'Retailer',    'business_category' => 'Real Estate Brokers',       'created_at' => $now, 'updated_at' => $now],
            ['business_type' => 'Retailer',    'business_category' => 'Real Estate Builders',      'created_at' => $now, 'updated_at' => $now],
            ['business_type' => 'Retailer',    'business_category' => 'Bakery',                    'created_at' => $now, 'updated_at' => $now],
            ['business_type' => 'Retailer',    'business_category' => "Men's Wear",               'created_at' => $now, 'updated_at' => $now],
            ['business_type' => 'Retailer',    'business_category' => "Women's Wear",             'created_at' => $now, 'updated_at' => $now],
            ['business_type' => 'Retailer',    'business_category' => 'Kids Wear',                 'created_at' => $now, 'updated_at' => $now],

            // Wholesale
            ['business_type' => 'Wholesale',   'business_category' => 'Pharmaceutical',            'created_at' => $now, 'updated_at' => $now],

            // Manufacturer (no specific categories shown; add more as needed)
            // If you want a placeholder row for Manufacturer type only (category null), uncomment:
            ['business_type' => 'Manufacturer', 'business_category' => 'Test1', 'created_at' => $now, 'updated_at' => $now],
        ];

        /**
         * Use upsert for idempotency. This expects a unique index on (business_type, business_category).
         * If you decided not to add the composite unique, you can switch to insertOrIgnore().
         */
        DB::table('industries')->upsert(
            $rows,
            ['business_type', 'business_category'],   // uniqueBy (composite)
            ['updated_at']                             // columns to update on conflict
        );
    }
}
