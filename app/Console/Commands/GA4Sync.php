<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\GA4Service;
use App\Services\GA4DatabaseSync;
use Exception;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class GA4Sync extends Command
{
    protected $signature = 'ga4:sync {startDate?} {endDate?}';
    protected $description = 'Fetch GA4 data and sync to database';

    public function handle()
    {
        try {
            // Get last sync date or default to yesterday
            $lastSyncEnd = Cache::get('ga4_last_sync_end', Carbon::yesterday()->format('Y-m-d'));

            // If manual arguments are passed, use them; otherwise use last sync + today
            $startDate = $this->argument('startDate')
                ?? Carbon::parse($lastSyncEnd)->addDay()->format('Y-m-d');
            $endDate = $this->argument('endDate')
                ?? Carbon::today()->format('Y-m-d');

            // If startDate is after endDate, backtrack 1 day to include today
            if (Carbon::parse($startDate)->gt(Carbon::parse($endDate))) {
                $startDate = Carbon::today()->format('Y-m-d');
                $endDate = Carbon::today()->format('Y-m-d');
            }

            // Run GA4 sync
            $simpleGA4 = new GA4Service(storage_path('google-credentials.json'), '504850126');
            $sync = new GA4DatabaseSync($simpleGA4);
            $result = $sync->sync($startDate, $endDate);

            // Handle success/failure
            if ($result['success']) {
                // Always store today as last synced end date
                Cache::forever('ga4_last_sync_end', $endDate);
                $this->info("GA4 sync successful. Records: {$result['records']}. Synced from {$startDate} to {$endDate}.");
            } else {
                $this->error("GA4 sync failed: {$result['error']}");
            }
        } catch (Exception $e) {
            $this->error("Exception: " . $e->getMessage());
        }
    }
}
