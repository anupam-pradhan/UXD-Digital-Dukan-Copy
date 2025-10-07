<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Loop over customers and backfill passwords
        DB::table('customers')
            ->select('id', 'userphone')
            ->whereNotNull('userphone')
            ->where('userphone', '!=', '')
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $r) {
                    $plain = trim((string) $r->userphone);

                    // Hash for auth
                    $hashed = Hash::make($plain);

                    // Encrypt for admin view (two-way)
                    $encrypted = Crypt::encryptString($plain);

                    DB::table('customers')
                        ->where('id', $r->id)
                        ->update([
                            'password'     => $hashed,
                            'password_enc' => $encrypted,
                        ]);
                }
            });
    }

    public function down(): void
    {
        // optional rollback: clear password/password_enc
        Customer::withTrashed()->update([
            'password'     => null,
            'password_enc' => null,
        ]);
    }
};
