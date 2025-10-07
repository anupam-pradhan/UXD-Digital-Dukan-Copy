<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('banner_images', function (Blueprint $table) {
            if (! Schema::hasColumn('banner_images', 'public_id')) {
                $table->string('public_id', 191)->nullable()->after('image');
            }

            try { $table->index('customer_id', 'banner_images_customer_id_index'); } catch (\Throwable $e) {}

            try {
                $table->foreign('customer_id', 'banner_images_customer_id_fk')
                    ->references('id')->on('customers')
                    ->onDelete('cascade');
            } catch (\Throwable $e) {}
        });
    }

    public function down(): void
    {
        Schema::table('banner_images', function (Blueprint $table) {
            try { $table->dropForeign('banner_images_customer_id_fk'); } catch (\Throwable $e) {}
            try { $table->dropIndex('banner_images_customer_id_index'); } catch (\Throwable $e) {}
            // keep public_id; drop if you insist
            // if (Schema::hasColumn('banner_images', 'public_id')) $table->dropColumn('public_id');
        });
    }
};
