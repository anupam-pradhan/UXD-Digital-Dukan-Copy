<?php

// database/migrations/2025_09_29_000001_create_customer_statuses_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('customer_statuses', function (Blueprint $t) {
            $t->unsignedBigInteger('customer_id')->primary();
            $t->string('disposition', 50)->nullable(); // 'Sample Demo','Free Trial','Prospect','Not Interested','Paid'
            $t->text('remark')->nullable();
            $t->timestamps();

            $t->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $t->index('disposition');
        });
    }
    public function down(): void { Schema::dropIfExists('customer_statuses'); }
};
