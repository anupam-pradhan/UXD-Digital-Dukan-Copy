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
        Schema::table('categories', function (Blueprint $table) {
            // Create boolean hide_show, default true (= show), positioned after is_active
            if (!Schema::hasColumn('categories', 'hide_show')) {
                $table->boolean('hide_show')
                    ->default(true)
                    ->after('is_active');
            }

            // Composite index for fast per-customer filtering:
            // WHERE customer_id = ? AND hide_show = 1
            $table->index(['customer_id', 'hide_show'], 'idx_categories_customer_hide_show');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // Drop composite index first (if it exists in this schema)
            $table->dropIndex('idx_categories_customer_hide_show');

            // Then drop the column
            if (Schema::hasColumn('categories', 'hide_show')) {
                $table->dropColumn('hide_show');
            }
        });
    }
};
