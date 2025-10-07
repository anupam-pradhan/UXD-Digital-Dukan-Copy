<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customer_copies', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('source_customer_id');
            $t->unsignedBigInteger('new_customer_id')->nullable();

            $t->string('new_username')->nullable(); // proposed/actual target username
            $t->string('name_affix')->default(' Copy');
            $t->string('slug_suffix')->default('-copy');

            $t->enum('status', ['queued','running','finished','failed','canceled'])->default('queued');
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();

            $t->json('metrics')->nullable();   // counts: categories, products, images, banners, etc.
            $t->text('error')->nullable();     // last error if failed

            $t->unsignedBigInteger('requested_by_admin_id')->nullable();

            $t->timestamps();

            $t->foreign('source_customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $t->foreign('new_customer_id')->references('id')->on('customers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_copies');
    }
};
