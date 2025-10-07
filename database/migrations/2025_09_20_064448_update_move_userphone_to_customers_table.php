<?php

// database/migrations/2025_09_20_000001_backfill_userphone_password.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration {
    public function up(): void
    {
        // 1) Add index (Laravel will handle duplicate name issue if re-run)
        Schema::table('customers', function (Blueprint $t) {
            $t->index('userphone', 'idx_customers_userphone');
        });

        // 2) Backfill from phone_number → userphone/password/password_enc
        $customers = DB::table('customers')
            ->select('id', 'userphone', 'phone_number', 'password', 'password_enc')
            ->get();

        foreach ($customers as $c) {
            $loginPhone = trim((string)($c->userphone ?: $c->phone_number ?: ''));
            if ($loginPhone === '') {
                continue;
            }

            $update = [];

            if (empty($c->userphone)) {
                $update['userphone'] = $loginPhone;
            }
            if (empty($c->password)) {
                $update['password'] = Hash::make($loginPhone);
            }
            if (empty($c->password_enc)) {
                $update['password_enc'] = encrypt($loginPhone);
            }

            if (!empty($update)) {
                DB::table('customers')->where('id', $c->id)->update($update);
            }
        }

        // 3) (Optional) reorder in phpMyAdmin — only needed if you care about visual order
        DB::statement("ALTER TABLE customers MODIFY COLUMN `password` VARCHAR(255) NULL AFTER `userphone`");
        DB::statement("ALTER TABLE customers MODIFY COLUMN `password_enc` TEXT NULL AFTER `password`");
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $t->dropIndex('idx_customers_userphone');
        });
        // No rollback for data backfill
    }
};
