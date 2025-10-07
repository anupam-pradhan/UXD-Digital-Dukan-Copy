<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rows = [
            [
                'industry_id' => 25,
                'name' => 'All Cakes',
                'slug' => 'all-cakes',
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'industry_id' => 25,
                'name' => 'Photo Cakes',
                'slug' => 'photo-cakes',
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'industry_id' => 25,
                'name' => 'Eggless Cake',
                'slug' => 'eggless-cake',
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'industry_id' => 25,
                'name' => 'Fruit Cakes',
                'slug' => 'fruit-cakes',
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'industry_id' => 25,
                'name' => 'Dry Cakes',
                'slug' => 'dry-cakes',
                'is_active' => true,
                'sort_order' => 5,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
        ];

        DB::table('categories')->upsert(
            $rows,
            ['slug'], // unique key
            ['updated_at'] // columns to update
        );
    }
}
