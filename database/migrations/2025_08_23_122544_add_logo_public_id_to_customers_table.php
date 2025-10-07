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
            // Add the logo_public_id column (nullable since not all customers may have it initially)
            $table->string('logo_public_id')->nullable()->after('logo');
            // adjust `after('logo')` if you have a `logo` column, otherwise remove it
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('logo_public_id');
        });
    }
};
