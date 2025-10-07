<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerCopy extends Model
{
    protected $fillable = [
        'source_customer_id',
        'new_customer_id',
        'new_username',
        'name_affix',
        'slug_suffix',
        'status',
        'started_at',
        'finished_at',
        'metrics',
        'error',
        'requested_by_admin_id',
    ];

    protected $casts = [
        'metrics'     => 'array',
        'started_at'  => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function sourceCustomer() { return $this->belongsTo(Customer::class, 'source_customer_id'); }
    public function newCustomer()    { return $this->belongsTo(Customer::class, 'new_customer_id'); }
    public function requestedBy()    { return $this->belongsTo(Admin::class, 'requested_by_admin_id'); }
}
