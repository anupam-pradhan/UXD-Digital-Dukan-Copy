<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1) Reorder phone_number after username (MySQL only; safe no-op otherwise)
        if ($this->isMySql() && Schema::hasColumn('customers', 'phone_number') && Schema::hasColumn('customers', 'username')) {
            DB::statement("ALTER TABLE customers MODIFY phone_number VARCHAR(20) NULL AFTER username");
        }

        // 2) Customers: add columns + indexes (with guards)
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('phone_number');
            }
            if (!Schema::hasColumn('customers', 'industry_id')) {
                $table->unsignedInteger('industry_id')->default(0)->after('id');
            }
            if (!Schema::hasColumn('customers', 'admin_id')) {
                $table->unsignedInteger('admin_id')->default(0)->after('industry_id');
            }
            if (Schema::hasColumn('customers', 'reseller_id') && !Schema::hasColumn('customers', 'super_reseller_id')) {
                $table->unsignedInteger('super_reseller_id')->default(0)->after('reseller_id');
            }

            // Indexes (use explicit names for reliable rollback)
            if (Schema::hasColumn('customers', 'phone_number')) {
                $table->index('phone_number', 'customers_phone_number_index');
            }
            if (Schema::hasColumn('customers', 'industry_id')) {
                $table->index('industry_id', 'customers_industry_id_index');
            }
            if (Schema::hasColumn('customers', 'super_reseller_id')) {
                $table->index('super_reseller_id', 'customers_super_reseller_id_index');
            }
            if (Schema::hasColumn('customers', 'admin_id')) {
                $table->index('admin_id', 'customers_admin_id_index');
            }
            if (Schema::hasColumn('customers', 'is_active')) {
                $table->index('is_active', 'customers_is_active_index');
            }
        });

        // 3) Products: drop unneeded columns (guarded)
        Schema::table('products', function (Blueprint $table) {
            $drops = [];
            foreach (['industry_id', 'admin_id', 'super_reseller_id', 'reseller_id', 'image'] as $col) {
                if (Schema::hasColumn('products', $col)) $drops[] = $col;
            }
            if (!empty($drops)) {
                $table->dropColumn($drops);
            }
            $table->index('category_id', 'category_id_index');
            $table->unique(['customer_id', 'name']);
        });

        // 4) Resellers: add admin_id (guarded)
        Schema::table('resellers', function (Blueprint $table) {
            if (!Schema::hasColumn('resellers', 'admin_id')) {
                // Insert after super_reseller_id only if that column exists; otherwise, just add.
                if (Schema::hasColumn('resellers', 'super_reseller_id')) {
                    $table->unsignedInteger('admin_id')->default(0)->after('super_reseller_id');
                } else {
                    $table->unsignedInteger('admin_id')->default(0);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1) Customers: drop indexes then columns (guarded)
        Schema::table('customers', function (Blueprint $table) {
            // Drop indexes by explicit names (if columns existed in up)
            $this->dropIndexIfExists('customers', 'customers_phone_number_index');
            $this->dropIndexIfExists('customers', 'customers_industry_id_index');
            $this->dropIndexIfExists('customers', 'customers_super_reseller_id_index');
            $this->dropIndexIfExists('customers', 'customers_admin_id_index');
            $this->dropIndexIfExists('customers', 'customers_is_active_index');

            // Drop columns (guarded)
            $drops = [];
            foreach (['is_active', 'industry_id', 'admin_id', 'super_reseller_id'] as $col) {
                if (Schema::hasColumn('customers', $col)) $drops[] = $col;
            }
            if (!empty($drops)) {
                $table->dropColumn($drops);
            }
        });

        // (Optional) Move phone_number back to an earlier position if needed
        // Adjust the "AFTER ..." target to your original column (e.g., 'email')
        if ($this->isMySql() && Schema::hasColumn('customers', 'phone_number')) {
            // Change AFTER target to your original position as applicable
            if (Schema::hasColumn('customers', 'email')) {
                DB::statement("ALTER TABLE customers MODIFY phone_number VARCHAR(20) NULL AFTER email");
            }
        }

        // 2) Products: re-add previously dropped columns (with reasonable defaults)
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'industry_id')) {
                $table->unsignedInteger('industry_id')->default(0)->after('id');
            }
            if (!Schema::hasColumn('products', 'admin_id')) {
                $table->unsignedInteger('admin_id')->default(0)->after('industry_id');
            }
            if (!Schema::hasColumn('products', 'super_reseller_id')) {
                $table->unsignedInteger('super_reseller_id')->default(0)->after('admin_id');
            }
            if (!Schema::hasColumn('products', 'reseller_id')) {
                $table->unsignedInteger('reseller_id')->default(0)->after('super_reseller_id');
            }
            if (!Schema::hasColumn('products', 'image')) {
                $table->string('image')->nullable()->after('name');
            }
            $table->dropIndex('category_id_index');
            $table->dropUnique('products_customer_id_name_unique');

        });

        // 3) Resellers: remove admin_id
        Schema::table('resellers', function (Blueprint $table) {
            if (Schema::hasColumn('resellers', 'admin_id')) {
                $table->dropColumn('admin_id');
            }
        });
    }

    /**
     * Helpers
     */
    private function isMySql(): bool
    {
        return DB::getDriverName() === 'mysql';
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        // Laravel does not expose "hasIndex" natively; use try/catch on drop.
        try {
            Schema::table($table, function (Blueprint $t) use ($index) {
                $t->dropIndex($index);
            });
        } catch (\Throwable $e) {
            // ignore if index does not exist
        }
    }
};
