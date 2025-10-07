<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HeaderTemplate extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        // DB::table('header_templates')->truncate();
        $templates = [
            'HeaderOne',
            'HeaderTwo',
            'HeaderThree',
            'HeaderFour',
            'HeaderFive',
            'HeaderSix'
        ];

        foreach ($templates as $template) {
            DB::table('header_templates')->insert([
                'name' => $template,
                'template_image' => "/customerImages/headersample/".$template.".png",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
