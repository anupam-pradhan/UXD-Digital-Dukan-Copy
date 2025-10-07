<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    //

    protected $casts = [
        'customer_id'  => 'integer',
        'category_id'  => 'integer',
        'is_active' => 'boolean',
        'stock_qty' => 'integer',
        'is_pinned' => 'boolean',
        'pin_order' => 'integer',
        'pinned_at' => 'datetime',
    ];

    protected $fillable = [
        'customer_id',
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'is_active',

        'sort_order',
        'stock_qty',
        'is_pinned',
        'pin_order',
        'pinned_at',
    ];

    protected $attributes = ['stock_qty' => 10];

    protected $appends = ['in_stock'];

    // public function images()
    // {
    //     return $this->hasMany(\App\Models\ProductDetails::class);
    // }

    public function images(){
        return $this->hasMany(ProductDetails::class, 'product_id')
                    ->orderBy("is_primary", "DESC")
                    ->orderBy("sort_order", "ASC");
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class);
    }

    public function category()
    {
        return $this->belongsTo(\App\Models\Category::class);
    }

    public function firstImage()
    {
        return $this->hasOne(ProductDetails::class)
            ->orderByDesc('is_primary')
            ->orderBy('id', 'asc');
    }


    public function scopeOutOfStock($q)
    {
        return $q->where('stock_qty', '<=', 0);
    }

    public function scopeInStock($q)
    {
        return $q->where('stock_qty', '>', 0);
    }
    public function scopePinned($q){
        return $q->where('is_pinned', true);
    }

    public function scopePinOrdered($q)  {
        // Show pinned first in defined order, then others
        return $q->orderByDesc('is_pinned')
                 ->orderByRaw('pin_order IS NULL') // nulls last
                 ->orderBy('pin_order')
                 ->orderByDesc('id');
    }

    public function getPriceAttribute($value)
    {
        // If database value is 0.00 → treat as null in your app
        return $value == 0 ? null : $value;
    }


    /** Fast bulk disable for a customer's products in a category. */
    public static function disableByCategory(int $customerId, int $categoryId): int
    {
        return static::query()
            ->where('customer_id', $customerId)
            ->where('category_id', $categoryId)
            ->where('is_active', 1)
            ->update([
                'is_active'  => 0,
                // 👇 ensure disabled items are not pinned
                'is_pinned'  => 0,
                'pin_order'  => null,
                'pinned_at'  => null,
                'updated_at' => now(),
        ]);
    }

    /** Fast bulk enable for a customer's products in a category. */
    public static function enableByCategory(int $customerId, int $categoryId): int
    {
        return static::query()
            ->where('customer_id', $customerId)
            ->where('category_id', $categoryId)
            ->where('is_active', 0)
            ->update(['is_active' => 1, 'updated_at' => now()]);
    }

    /** Count currently disabled products in this category for this customer. */
    public static function countDisabledByCategory(int $customerId, int $categoryId): int
    {
        return (int) static::query()
            ->where('customer_id', $customerId)
            ->where('category_id', $categoryId)
            ->where('is_active', 0)
            ->count('id');
    }

    /** NEW: active scope for consistency */
    public function scopeActive($q) {
        return $q->where('is_active', true);
    }

    public function getInStockAttribute(): bool
    {
        // Use attribute directly to avoid triggering queries; default to 0 if missing
        $qty = (int) ($this->attributes['stock_qty'] ?? $this->stock_qty ?? 0);
        return $qty > 0;
    }

}
