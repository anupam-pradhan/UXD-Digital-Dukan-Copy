<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Add columns if missing
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'header_template_id')) {
                $table->unsignedBigInteger('header_template_id')->nullable()->after('logo_public_id');
            }
            if (!Schema::hasColumn('customers', 'product_template_id')) {
                $table->unsignedBigInteger('product_template_id')->nullable()->after('header_template_id');
            }
        });

        // 2) Add indexes (idempotent names to avoid collisions)
        Schema::table('customers', function (Blueprint $table) {
            // Indexes only if not already present (Laravel doesn't provide a direct hasIndex; rely on unique names)
            $table->index('header_template_id', 'customers_header_template_idx');
            $table->index('product_template_id', 'customers_product_template_idx');
        });

        // 3) Add FKs (separate call so it works across DBs)
        Schema::table('customers', function (Blueprint $table) {
            // Drop pre-existing FKs with same names if you had them earlier (safe no-op on fresh installs)
            // try { $table->dropForeign('customers_header_template_fk'); } catch (\Throwable $e) {}
            // try { $table->dropForeign('customers_product_template_fk'); } catch (\Throwable $e) {}

            $table->foreign('header_template_id', 'customers_header_template_fk')
                ->references('id')->on('header_templates')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('product_template_id', 'customers_product_template_fk')
                ->references('id')->on('product_templates')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        // Remove FKs first
        Schema::table('customers', function (Blueprint $table) {
            try { $table->dropForeign('customers_header_template_fk'); } catch (\Throwable $e) {}
            try { $table->dropForeign('customers_product_template_fk'); } catch (\Throwable $e) {}

            // Drop indexes
            try { $table->dropIndex('customers_header_template_idx'); } catch (\Throwable $e) {}
            try { $table->dropIndex('customers_product_template_idx'); } catch (\Throwable $e) {}
        });

        // Optionally drop the columns (only if you want a full rollback of this feature)
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'product_template_id')) {
                $table->dropColumn('product_template_id');
            }
            if (Schema::hasColumn('customers', 'header_template_id')) {
                $table->dropColumn('header_template_id');
            }
        });
    }
};
