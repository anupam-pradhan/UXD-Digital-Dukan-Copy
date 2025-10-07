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
            $table->string('phone_number')->nullable()->after('business_name'); // temporary placement

            // Reorder to place it before 'whatsapp_number'
            // if (Schema::hasColumn('customers', 'whatsapp_number')) {
            //     $table->after('business_name', function (Blueprint $table) {
            //         $table->string('phone_number')->nullable()->after('business_name');
            //     });
            // }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('phone_number');
        });
    }
};
