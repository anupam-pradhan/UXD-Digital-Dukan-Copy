<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Models\Customer;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $now = Carbon::now();
        $rows = [
            [
                'name' => 'Nazir',
                'username' => 'cakeshop',
                'password' => bcrypt('123456'),
                'email' => 'nazirsayyed230@gmail.com',
                'reseller_id' => 1, // Assuming this is the ID of the reseller created in ResellerSeeder
                'header_template_id' => 1,
                'product_template_id' => 1,
                'business_name' => 'Robin Balloon',
                'logo' => 'https://res.cloudinary.com/dosrji8sm/image/upload/v1754027480/cakeshop-logo_tq3k1l.png', // Example logo URL
                'google_map_url' => 'https://goo.gl/maps/xyz123', // Example URL
                'whatsapp_number' => '+1234567890',
                'instagram_id' => 'nazir_cakes',
                'youtube_url' => 'https://youtube.com/channel/xyz123',
                'created_at' => $now,
                'updated_at' => $now
            ],
        ];

        DB::table('customers')->upsert(
            $rows,
            ['username'],   // uniqueBy (composite)
            ['updated_at']                             // columns to update on conflict
        );

        $customer = Customer::find(1);
        $customer->assignRole('Customer');


    }
}
