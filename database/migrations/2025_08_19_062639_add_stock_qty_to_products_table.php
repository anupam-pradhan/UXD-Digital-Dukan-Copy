<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            //
            Schema::table('products', function (Blueprint $table) {
                // If your table is huge, consider adding this in small batches or during maintenance.
                $table->unsignedInteger('stock_qty')->default(0)->after('is_active');

                // Optional but recommended index for filtering & totals
                $table->index(['customer_id', 'is_active', 'stock_qty'], 'idx_products_customer_active_stock');
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            //
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('idx_products_customer_active_stock');
                $table->dropColumn('stock_qty');
            });
        });
    }
};
