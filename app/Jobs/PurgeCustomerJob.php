<?php

namespace App\Jobs;

use App\Models\{Customer, CustomerPurge, Product, ProductDetails, Category, BannerImage};
use App\Http\Middleware\CacheApiResponse;
use App\Services\Media\R2Service;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\{DB, Log, Cache};
use Throwable;

class PurgeCustomerJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public function __construct(public int $purgeId) {}

    public function handle(R2Service $storage): void
    {
        $purge = CustomerPurge::find($this->purgeId);
        if (! $purge) return;
        if ($purge->status !== 'queued') return;

        $this->setPhase($purge, 'starting', 1);
        $purge->update(['status' => 'running', 'started_at' => now()]);

        // One-per-customer purge guard
        $lock = Cache::lock("customers.purge.lock.{$purge->customer_id}", 1800);
        if (! $lock->get()) {
            // another purge is already running for this customer
            $purge->update([
                'status'      => 'failed',
                'error'       => 'Another purge is already in progress for this customer.',
                'finished_at' => now(),
                'phase'       => 'failed',
                'progress'    => 100,
            ]);
            return;
        }

        try {
            $metrics = [
                'mode'       => $purge->mode,
                'db_deleted' => [],
                'storage'    => ['public_ids' => 0, 'folders' => []],
            ];

            // Lock the customer row INSIDE a transaction so the lock is real
            $this->setPhase($purge, 'locking_customer', 3);

            $username = null;
            DB::transaction(function () use ($purge, &$username) {
                $customer = Customer::query()->lockForUpdate()->find($purge->customer_id);
                if (! $customer) {
                    throw new \RuntimeException('Customer not found');
                }
                $username = (string) $customer->username;
            });

            if ($username === null || $username === '') {
                $purge->update([
                    'status'      => 'failed',
                    'error'       => 'Customer not found',
                    'finished_at' => now(),
                    'phase'       => 'failed',
                    'progress'    => 100,
                ]);
                return;
            }

            // ----- Collect only THIS customer's public_ids (ownership guard) -----
            $this->setPhase($purge, 'collect_assets', 8);

            $publicIds = [];

            ProductDetails::query()
                ->select('public_id')
                ->whereHas('product', fn($q) => $q->where('customer_id', $purge->customer_id))
                ->whereNotNull('public_id')
                ->chunk(1000, function ($rows) use (&$publicIds) {
                    foreach ($rows as $r) {
                        if (!empty($r->public_id)) $publicIds[] = (string) $r->public_id;
                    }
                });

            if (class_exists(BannerImage::class)) {
                BannerImage::query()
                    ->select('public_id')
                    ->where('customer_id', $purge->customer_id)
                    ->whereNotNull('public_id')
                    ->chunk(1000, function ($rows) use (&$publicIds) {
                        foreach ($rows as $r) {
                            if (!empty($r->public_id)) $publicIds[] = (string) $r->public_id;
                        }
                    });
            }

            // Strict ownership filter: keep only keys starting with "<username>/"
            $prefix = $username . '/';
            $publicIds = array_values(array_filter($publicIds, function ($k) use ($prefix) {
                // public_id is stored tenant-relative in your app; this keeps it safe.
                return is_string($k) && str_starts_with($k, $prefix);
            }));

            // ----- DB delete (short transaction), scoped to customer -----
            $this->setPhase($purge, 'db_delete', 12);

            try {
                DB::transaction(function () use ($purge) {
                    $customer = Customer::query()->lockForUpdate()->find($purge->customer_id);
                    if (! $customer) {
                        throw new \RuntimeException('Customer not found');
                    }

                    if ($purge->mode === 'content') {
                        ProductDetails::whereIn('product_id', function ($q) use ($customer) {
                            $q->select('id')->from('products')->where('customer_id', $customer->id);
                        })->delete();

                        // Reset logo & clear ownership key
                        $customer->update([
                            'logo'           => 'https://media.uxdigitaldukaan.app/ux-digital-dukaan/ux-digital-dukaan-placeholders/logo-placeholder.png',
                            'logo_public_id' => null,
                        ]);

                        Product::where('customer_id', $customer->id)->delete();
                        Category::where('customer_id', $customer->id)->delete();
                        if (class_exists(BannerImage::class)) {
                            BannerImage::where('customer_id', $customer->id)->delete();
                        }

                        DB::table('personal_access_tokens')
                            ->where('tokenable_type', Customer::class)
                            ->where('tokenable_id', $customer->id)
                            ->delete();
                    } else {
                        // Full account purge
                        ProductDetails::whereIn('product_id', function ($q) use ($customer) {
                            $q->select('id')->from('products')->where('customer_id', $customer->id);
                        })->forceDelete();

                        Product::where('customer_id', $customer->id)->forceDelete();
                        Category::where('customer_id', $customer->id)->forceDelete();
                        if (class_exists(BannerImage::class)) {
                            BannerImage::where('customer_id', $customer->id)->forceDelete();
                        }

                        DB::table('personal_access_tokens')
                            ->where('tokenable_type', Customer::class)
                            ->where('tokenable_id', $customer->id)
                            ->delete();

                        $customer->forceDelete();
                    }
                });
            } catch (Throwable $e) {
                $purge->update([
                    'status'      => 'failed',
                    'error'       => substr($e->getMessage(), 0, 5000),
                    'finished_at' => now(),
                    'phase'       => 'failed',
                    'progress'    => 100,
                ]);
                return;
            }

            $this->setPhase($purge, 'db_deleted', 30);

            // ---- After-commit: cache + storage cleanup (still ownership-safe) ----
            DB::afterCommit(function () use ($storage, $username, $publicIds, &$metrics, $purge) {
                try {
                    // 1) Clear cache
                    $this->setPhase($purge, 'cache_clear', 35);
                    try { CacheApiResponse::clearForSlug($username); } catch (\Throwable $e) {
                        Log::warning('Cache clear failed: '.$username.' :: '.$e->getMessage());
                    }

                    // Progress weights
                    $base = 35;
                    $wIds = 40;
                    $wFol = 25;

                    // 2) Delete assets by IDs (already filtered to this username)
                    $this->setPhase($purge, 'storage_delete_ids', $base);
                    $totalIds = count($publicIds);
                    $metrics['storage']['public_ids'] = $totalIds;

                    if ($totalIds > 0) {
                        $chunks = array_chunk($publicIds, 200);
                        $totChunks = max(1, count($chunks));
                        $doneChunks = 0;

                        foreach ($chunks as $chunk) {
                            $storage->deleteManyByPublicId($chunk);
                            $doneChunks++;
                            $pct = $base + (int) round(($doneChunks / $totChunks) * $wIds);
                            $this->setPhase($purge, "storage_delete_ids ({$doneChunks}/{$totChunks})", min($pct, $base + $wIds));
                        }
                    } else {
                        $this->setPhase($purge, 'storage_delete_ids (none)', $base + $wIds);
                    }

                    // 3) Delete the entire tenant folder tree (final guard on username)
                    $this->setPhase($purge, 'storage_delete_folder', $base + $wIds);

                    // safety: only allow simple usernames to become folder roots
                    if (!preg_match('/^[A-Za-z0-9._-]+$/', $username)) {
                        throw new \RuntimeException('Unsafe username for folder purge.');
                    }

                    $root = $username; // tenant-relative
                    $summary = $storage->deleteFolder($root);
                    $metrics['storage']['folders'][] = $summary;

                    // Complete
                    CustomerPurge::whereKey($purge->id)->update([
                        'status'      => 'completed',
                        'finished_at' => now(),
                        'metrics'     => $metrics,
                        'phase'       => 'completed',
                        'progress'    => 100,
                    ]);
                } catch (Throwable $e) {
                    Log::warning('Storage purge failed: '.$e->getMessage(), ['purge_id'=>$purge->id]);
                    CustomerPurge::whereKey($purge->id)->update([
                        'status'      => 'failed',
                        'finished_at' => now(),
                        'error'       => substr($e->getMessage(), 0, 5000),
                        'metrics'     => $metrics,
                        'phase'       => 'failed',
                        'progress'    => 100,
                    ]);
                }
            });
        } finally {
            optional($lock)->release();
        }
    }

    public function failed(Throwable $e): void
    {
        CustomerPurge::whereKey($this->purgeId)->update([
            'status'      => 'failed',
            'finished_at' => now(),
            'error'       => substr($e->getMessage(), 0, 5000),
            'phase'       => 'failed',
            'progress'    => 100,
        ]);
    }

    /** Small helper to update phase/progress safely. */
    protected function setPhase(CustomerPurge $purge, string $phase, int $progress): void
    {
        try {
            CustomerPurge::whereKey($purge->id)->update([
                'phase'    => $phase,
                'progress' => max(0, min(100, $progress)),
            ]);
        } catch (\Throwable $e) {
            // non-fatal
        }
    }
}
