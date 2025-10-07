<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class ProductTemplate extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        // DB::table('product_templates')->truncate();
        $templates = [
            'ProductOne',
            'ProductTwo',
            'ProductThree',
            'ProductFour',
        ];

        foreach ($templates as $key => $template) {
            $i = $key + 1;
            DB::table('product_templates')->insert([
                'name' => $template,
                'template_image' => "/customerImages/productsample/Product{$i}.png",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }


    }
}
