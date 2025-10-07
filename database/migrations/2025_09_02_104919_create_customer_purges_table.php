<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('customer_purges', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->index();
            $table->enum('mode', ['account', 'content']);
            $table->enum('status', ['queued','running','completed','failed','canceled'])
                  ->default('queued')->index();
            $table->unsignedBigInteger('requested_by')->nullable()->index();
            $table->timestamp('scheduled_for')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->json('metrics')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
        });
    }

    public function down(): void {
        Schema::dropIfExists('customer_purges');
    }
};
