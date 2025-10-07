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
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'pin_home_title_status')) {
                $table->boolean('pin_home_title_status')
                    ->default(1) // default active
                    ->after('pin_home_title');

                // Add index for faster filtering (e.g., WHERE pin_home_title_status = 1)
                $table->index('pin_home_title_status', 'idx_customers_pin_home_title_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'pin_home_title_status')) {
                $table->dropIndex('idx_customers_pin_home_title_status');
                $table->dropColumn('pin_home_title_status');
            }
        });
    }
};
