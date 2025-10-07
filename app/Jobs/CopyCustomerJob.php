<?php

namespace App\Jobs;

use App\Models\CustomerCopy;
use App\Services\CopyCustomerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class CopyCustomerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public $backoff     = [60, 300, 900]; // seconds
    public int $timeout = 600;           // 20 minutes; tune to your media volume

    public function __construct(public int $customerCopyId) {}

    /** Extra safety: never let two jobs for the same source run together */
    public function middleware(): array
    {
        $copy = CustomerCopy::find($this->customerCopyId);
        $key  = $copy ? "copy-src-{$copy->source_customer_id}" : "copy-id-{$this->customerCopyId}";

        return [
            (new WithoutOverlapping($key))->expireAfter(1800)->dontRelease(),
        ];
    }

    public function handle(CopyCustomerService $svc): void
    {
        $copy = CustomerCopy::find($this->customerCopyId);
        if (! $copy) return;
        if (in_array($copy->status, ['canceled','finished'])) return;

        $lockKey = "customers.copy.lock.source.{$copy->source_customer_id}.job";
        $lock = Cache::lock($lockKey, 1800);
        if (! $lock->get()) return;

        try {
            $copy->refresh();
            if ($copy->status !== 'queued') return;

            $copy->update(['status'=>'running','started_at'=>now(),'error'=>null,
                'metrics' => array_merge((array)$copy->metrics, ['phase'=>'start','progress'=>5]),
            ]);

            // Optional one-time TLS diag (remove once stable)
            // \Log::info('TLS diag', [
            //     'php_binary'     => PHP_BINARY,
            //     'php_ini'        => php_ini_loaded_file(),
            //     'curl.cainfo'    => ini_get('curl.cainfo'),
            //     'openssl.cafile' => ini_get('openssl.cafile'),
            //     'verify_config'  => config('filesystems.disks.s3.options.http.verify'),
            // ]);

            $result = $svc->copy($copy);

            $copy->update([
                'status'          => 'finished',
                'finished_at'     => now(),
                'new_customer_id' => $result['new_customer_id'] ?? null,
                'metrics'         => array_merge((array)$copy->metrics, $result, ['phase'=>'done','progress'=>100]),
            ]);
        } catch (\Throwable $e) {
            $copy?->update(['status'=>'failed','finished_at'=>now(),'error'=>$e->getMessage()]);
            throw $e;
        } finally {
            optional($lock)->release();
        }
    }
}
