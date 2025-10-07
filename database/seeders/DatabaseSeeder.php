<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Environment flags:
     * - SEED_RESET=true   → (non-prod only) truncate listed tables before seeding
     * - SEED_DEMO=true    → (non-prod only) run optional DemoSeeder
     */
    public function run(): void
    {
        $isProd   = App::environment('production');
        $reset    = (bool) env('SEED_RESET', false);
        $seedDemo = !$isProd && (bool) env('SEED_DEMO', true);

        if ($reset && !$isProd) {
            $this->resetTables();
        } elseif ($reset && $isProd) {
            $this->command?->warn('SEED_RESET ignored in production for safety.');
        }

        // 1) Core reference & auth
        $this->safeCall(RoleSeeder::class);
        $this->safeCall(IndustriesSeeder::class);

        // 2) Templates / lookups (rename if your classes differ)
        $this->safeCall(HeaderTemplate::class);   // e.g. Database\Seeders\HeaderTemplateSeeder
        $this->safeCall(ProductTemplate::class);  // e.g. Database\Seeders\ProductTemplateSeeder

        // 3) Tenants / Accounts
        $this->safeCall(ResellerSeeder::class);
        $this->safeCall(CustomerSeeder::class);

        // 4) Domain data that depends on customers
        $this->safeCall(CategorySeeder::class);
        $this->safeCall(ProductSeeder::class);
        $this->safeCall(ProductDetailsSeeder::class);

        // 5) Optional demo data (only non-prod)
        if ($seedDemo) {
           // $this->safeCall(DemoSeeder::class); // create sample tenants/products/etc.
        }

        $this->command?->info('✅ Database seeded successfully.');
    }

    /**
     * Call a seeder if it exists; otherwise print a friendly warning.
     */
    protected function safeCall(string $seederClass): void
    {
        if (class_exists($seederClass)) {
            $this->call($seederClass);
        } else {
            $this->command?->warn("⚠️ Seeder not found: {$seederClass} (skipped)");
        }
    }

    /**
     * Danger: Truncates listed tables. Only runs outside production.
     */
    protected function resetTables(): void
    {
        $this->command?->warn('⚠️ Truncating tables (SEED_RESET=true)...');

        Schema::disableForeignKeyConstraints();

        foreach ($this->tablesToReset() as $table) {
            try {
                DB::table($table)->truncate();
            } catch (\Throwable $e) {
                $this->command?->warn("Skip truncate {$table}: " . $e->getMessage());
            }
        }

        Schema::enableForeignKeyConstraints();

        $this->command?->info('🧹 Truncate complete.');
    }

    /**
     * List of tables to truncate when SEED_RESET=true.
     * Adjust to your schema.
     */
    protected function tablesToReset(): array
    {
        return [
            // auth
            'users', 'roles', 'role_user',

            // reference
            'industries', 'header_templates', 'product_templates',

            // tenants
            'resellers', 'customers',

            // domain
            'categories', 'products', 'product_details',

            // tokens/logs/etc.
            'password_reset_tokens', 'personal_access_tokens',
        ];
    }
}
