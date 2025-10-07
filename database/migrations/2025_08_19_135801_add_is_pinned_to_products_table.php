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
                $table->boolean('is_pinned')->default(false)->after('is_active');
                $table->unsignedSmallInteger('pin_order')->nullable()->after('is_pinned');
                $table->timestamp('pinned_at')->nullable()->after('pin_order');

                $table->index(['customer_id', 'is_pinned']);
                $table->index(['customer_id', 'is_pinned', 'pin_order']);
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
            $table->dropIndex(['customer_id', 'is_pinned']);
            $table->dropIndex(['customer_id', 'is_pinned', 'pin_order']);
            $table->dropColumn(['is_pinned', 'pin_order', 'pinned_at']);
        });
    }
};
