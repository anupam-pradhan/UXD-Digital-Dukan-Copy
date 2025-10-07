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
        Schema::table('product_details', function (Blueprint $t) {
            // Drop old indexes if they exist
            // $t->dropIndex('product_details_product_id_index');
            // $t->dropIndex('idx_product_details_sort_order');
            // $t->dropIndex('idx_product_details_product_id_sort_order');
            // $t->dropColumn('sort_order'); // uncomment if you don’t need sort_order anymore

            // Add new columns if missing
            if (!Schema::hasColumn('product_details', 'public_id')) {
                $t->string('public_id')->nullable()->after('image');
            }

            if (!Schema::hasColumn('product_details', 'is_primary')) {
                $t->boolean('is_primary')->default(false)->after('sort_order');
            }

            // Make image column long enough for Cloudinary URLs
            // $t->string('image', 1024)->nullable()->change();

            // New index: product_id + sort_order
            // $t->index(['product_id', 'sort_order'], 'idx_product_details_product_id_sort_order');
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
        Schema::table('product_details', function (Blueprint $t) {
            if (Schema::hasColumn('product_details', 'public_id')) $t->dropColumn('public_id');
            if (Schema::hasColumn('product_details', 'is_primary')) $t->dropColumn('is_primary');

        });
    }
};
