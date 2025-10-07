<?php

namespace Database\Seeders;

use App\Models\Subscription;
use Illuminate\Database\Seeder;

class SubscriptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subscriptions = [
            ['name' => 'Free Trial', 'days' => 5],
            ['name' => 'Free Trial', 'days' => 10],
            ['name' => 'Free Trial', 'days' => 15],
            ['name' => 'Paid', 'days' => 90],
            ['name' => 'Paid', 'days' => 180],
            ['name' => 'Paid', 'days' => 365],
            ['name' => 'Sample', 'days' => 90],
            ['name' => 'Sample', 'days' => 180],
            ['name' => 'Sample', 'days' => 365],
        ];

        foreach ($subscriptions as $subscription) {
            Subscription::create($subscription);
        }
    }
}