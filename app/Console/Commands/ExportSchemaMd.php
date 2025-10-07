<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExportSchemaMd extends Command
{
    protected $signature = 'schema:export-md {--path= : Path to save schema.md}';
    protected $description = 'Export database schema into Markdown format';

    public function handle()
    {
        $path = $this->option('path') ?? base_path('schema.md');
        $tables = DB::select('SHOW TABLES');
        $database = DB::getDatabaseName();
        $key = "Tables_in_{$database}";

        $md = "# Database Schema for `{$database}`\n\n";

        foreach ($tables as $table) {
            $tableName = $table->$key;
            $md .= "## {$tableName}\n\n";
            $md .= "| Column | Type | Null | Key | Default | Extra |\n";
            $md .= "|--------|------|------|-----|---------|-------|\n";

            $columns = DB::select("SHOW FULL COLUMNS FROM {$tableName}");
            foreach ($columns as $col) {
                $md .= "| {$col->Field} | {$col->Type} | {$col->Null} | {$col->Key} | {$col->Default} | {$col->Extra} |\n";
            }

            $md .= "\n";
        }

        file_put_contents($path, $md);
        $this->info("Schema exported to {$path}");
    }
}
