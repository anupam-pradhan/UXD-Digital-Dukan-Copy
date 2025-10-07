<?php
// database/migrations/2025_09_09_000000_create_content_generations_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('content_generations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('customer_id')->index();
            $t->unsignedBigInteger('product_id')->nullable()->index();
            $t->string('model', 64);
            $t->integer('prompt_tokens')->default(0);
            $t->integer('completion_tokens')->default(0);
            $t->decimal('cost_usd', 8, 5)->default(0);
            $t->string('category')->nullable();
            $t->string('title')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('content_generations'); }
};
