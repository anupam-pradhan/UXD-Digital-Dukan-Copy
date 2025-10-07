<?php
// database/migrations/2025_08_13_000000_create_customer_refresh_tokens_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('customer_refresh_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 128)->unique();    // store SHA-256 of refresh token
            $table->string('user_agent')->nullable();
            $table->string('ip')->nullable();
            $table->timestamp('expires_at');               // e.g., +30 days
            $table->timestamp('used_at')->nullable();      // mark when rotated
            $table->timestamps();

            $table->index(['customer_id', 'expires_at']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('customer_refresh_tokens');
    }
};
