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
        Schema::create('ga4_reports', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('customer_slug');
            $table->text('event_names')->nullable();
            $table->integer('event_count')->default(0);
            $table->integer('page_views')->default(0);
            $table->integer('sessions')->default(0);
            $table->integer('scroll_count')->default(0);
            $table->integer('click_count')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ga4_reports');
    }
};
