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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('username')->unique();
            $table->string('password');
            $table->string('email')->nullable();

            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->unsignedBigInteger('header_template_id')->nullable();
            $table->unsignedBigInteger('product_template_id')->nullable();

            $table->string('business_name')->nullable();
            $table->string('google_map_url')->nullable();
            $table->string('whatsapp_number')->nullable();
            $table->string('instagram_id')->nullable();
            $table->string('youtube_url')->nullable();


            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
