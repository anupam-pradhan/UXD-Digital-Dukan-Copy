<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerRefreshToken extends Model
{
    //
    protected $fillable = [
        'customer_id','token_hash','user_agent','ip','expires_at','used_at'
    ];
    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];
}
