<?php

// app/Models/BannerImage.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

class BannerImage extends Model
{
    // use SoftDeletes;

    protected $fillable = [
        'customer_id',
        'public_id',
        'secure_url',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    // Scopes
    public function scopeForCustomer(Builder $q, int $customerId): Builder
    {
        return $q->where('customer_id', $customerId);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderBy('id');
    }

    // Relations
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
