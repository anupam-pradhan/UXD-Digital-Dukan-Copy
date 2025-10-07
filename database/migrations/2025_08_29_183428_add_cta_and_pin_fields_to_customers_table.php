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
            //
            if (! Schema::hasColumn('customers', 'pin_home_title')) {
                // 20 chars max as per requirement
                $table->string('pin_home_title', 20)->default('🏠 Home')->after('descriptions_page_button_text');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            //
            if (Schema::hasColumn('customers', 'pin_home_title')) {
                $table->dropColumn('pin_home_title');
            }
        });
    }
};
