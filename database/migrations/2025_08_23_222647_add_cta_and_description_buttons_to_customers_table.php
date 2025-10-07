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
            // CTA button (on product cards / etc.)
            $table->string('cta_button_text')
                  ->nullable()
                  ->default('Inquiry')
                  ->after('youtube_url'); // replace with the right column
            $table->boolean('cta_button_active')
                  ->default(true)
                  ->after('cta_button_text');

            // Description page button
            $table->string('descriptions_page_button_text')
                  ->nullable()
                  ->default('Place Order')
                  ->after('cta_button_active');
            $table->boolean('descriptions_page_button_active')
                  ->default(true)
                  ->after('descriptions_page_button_text');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'cta_button_text',
                'cta_button_active',
                'descriptions_page_button_text',
                'descriptions_page_button_active',
            ]);
        });
    }
};
