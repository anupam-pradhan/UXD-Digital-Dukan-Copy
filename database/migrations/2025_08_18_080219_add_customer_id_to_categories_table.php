<?php
// database/migrations/xxxx_xx_xx_xxxxxx_add_customer_id_to_categories_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // assumes customers.id is BIGINT UNSIGNED created via $table->id()
            $table->foreignId('customer_id')->nullable()->after('id')
                  ->constrained('customers') // change to 'users' if your table is users
                  ->cascadeOnUpdate()
                  ->restrictOnDelete();     // or ->cascadeOnDelete() if you want cascade
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id'); // drops FK + column index
            $table->dropColumn('customer_id');
        });
    }
};
