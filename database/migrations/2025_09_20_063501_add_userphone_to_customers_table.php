<?php

// database/migrations/2025_09_20_000001_add_userphone_and_password_enc.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            // Insert right after your existing username (if any) / email
            $t->string('userphone', 32)->nullable()->after('username'); // not unique as requested

            // Keep your existing 'password' column untouched (already working)
            $t->text('password_enc')->nullable()->after('password'); // two-way encrypted column
        });

        // One-time data migration: move old phone_number -> userphone
        // (Run only if 'phone_number' exists on this table)
        if (Schema::hasColumn('customers', 'phone_number')) {
            DB::statement("
                UPDATE customers
                SET userphone = CASE
                    WHEN (userphone IS NULL OR userphone = '') THEN phone_number
                    ELSE userphone
                END
            ");
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $t->dropColumn(['userphone', 'password_enc']);
        });
    }
};
