<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('customer_purges', function (Blueprint $table) {
            if (!Schema::hasColumn('customer_purges', 'progress')) {
                $table->unsignedTinyInteger('progress')->default(0)->after('status')->index();
            }
            if (!Schema::hasColumn('customer_purges', 'phase')) {
                $table->string('phase', 64)->nullable()->after('progress')->index();
            }
        });
    }

    public function down(): void {
        Schema::table('customer_purges', function (Blueprint $table) {
            if (Schema::hasColumn('customer_purges', 'phase')) {
                $table->dropColumn('phase');
            }
            if (Schema::hasColumn('customer_purges', 'progress')) {
                $table->dropColumn('progress');
            }
        });
    }
};
