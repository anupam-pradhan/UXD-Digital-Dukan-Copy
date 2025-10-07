<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use App\Models\Customer;

class RepairPasswordEnc extends Command
{
    protected $signature = 'repair:password-enc';
    protected $description = 'Repair all customers password_enc values to valid encrypted strings';

    public function handle()
    {
        $this->info('Repairing password_enc...');

        Customer::withTrashed()->chunkById(200, function ($customers) {
            foreach ($customers as $c) {
                $plain = $c->userphone ?: $c->phone_number;
                if (!$plain) continue;

                try {
                    // Try decrypt, skip if already valid
                    Crypt::decryptString($c->getRawOriginal('password_enc'));
                } catch (\Throwable $e) {
                    $c->password     = $plain; // mutator will hash + encrypt
                    $c->save();
                    $this->line("Fixed customer ID {$c->id}");
                }
            }
        });

        $this->info('All password_enc repaired.');
        return Command::SUCCESS;
    }
}
