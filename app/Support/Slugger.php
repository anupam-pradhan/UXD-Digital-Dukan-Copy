<?php
// app/Support/Slugger.php
namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

final class Slugger
{
    public static function uniqueForCustomer(string $name, int $customerId): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $i = 2;

        while (DB::table('products')->where('customer_id', $customerId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }
        return $slug;
    }

    public static function uniqueForCustomerBusiness(string $name){
        $base = Str::slug($name) ?: 'store';
        return $base;
    }
}
