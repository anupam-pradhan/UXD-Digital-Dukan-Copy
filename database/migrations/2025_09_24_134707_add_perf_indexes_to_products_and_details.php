<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['customer_id', 'is_active', 'is_pinned', 'pin_order', 'sort_order'], 'idx_products_homepage');
            $table->index(['customer_id', 'category_id', 'is_active', 'sort_order'], 'idx_products_category');
            $table->index(['customer_id', 'is_active', 'sort_order'], 'idx_products_all_active');
        });

        Schema::table('product_details', function (Blueprint $table) {
            $table->index(['product_id', 'is_primary', 'sort_order'], 'idx_details_primary_sort');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_homepage');
            $table->dropIndex('idx_products_category');
            $table->dropIndex('idx_products_all_active');
        });

        Schema::table('product_details', function (Blueprint $table) {
            $table->dropIndex('idx_details_primary_sort');
        });
    }
};
