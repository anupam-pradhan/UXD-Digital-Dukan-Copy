<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Category extends Model
{
    //

    protected $fillable = ['name', 'slug', 'sort_order', 'is_active', 'customer_id', 'hide_show'];

    // public function customer()
    // {
    //     return $this->belongsTo(\App\Models\Product::class);
    // }
    protected $casts = [
        'enabled'   => 'boolean',   // cast the aliased field
        // 'is_active' => 'boolean', // optional if you also expose is_active elsewhere
        'hide_show' => 'boolean'
    ];

    protected $attributes = [
        'hide_show' => true,
    ];


    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeForCustomer($query, ?int $customerId = null)
    {
        $customerId ??= auth()->user()?->customer_id;
        return $query->where('customer_id', $customerId);
    }

    /** Scope: visible = NOT hidden */
    public function scopeVisible($query)
    {
        return $query->where('hide_show', true);
    }

    /** Scope: active flag */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
