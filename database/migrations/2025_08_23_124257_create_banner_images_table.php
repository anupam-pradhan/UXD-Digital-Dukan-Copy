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
        // Create banner_images table
        Schema::create('banner_images', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->string('public_id')->index();       // Cloudinary or CDN public_id
            $table->string('secure_url')->nullable();   // Optional direct URL
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // Helpful indexes
            $table->index(['customer_id', 'sort_order'], 'banner_customer_sort_idx');
            $table->unique(['customer_id', 'public_id'], 'banner_customer_publicid_unique');
        });

        // Drop old single banner_image column from customers (if exists)
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'banner_image')) {
                $table->dropColumn('banner_image');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the banners table
        Schema::dropIfExists('banner_images');

        // Restore the old banner_image column on customers
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'banner_image')) {
                $table->string('banner_image')->nullable()->after('logo_public_id');
            }
        });
    }
};
