<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerPurge extends Model
{
    protected $fillable = [
        'customer_id','mode','status','requested_by','scheduled_for',
        'started_at','finished_at','metrics','error',
        'progress','phase', // ⬅️ NEW
    ];

    protected $casts = [
        'metrics'       => 'array',
        'scheduled_for' => 'datetime',
        'started_at'    => 'datetime',
        'finished_at'   => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
