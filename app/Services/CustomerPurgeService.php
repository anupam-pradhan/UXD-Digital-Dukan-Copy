<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPurge;
use App\Jobs\PurgeCustomerJob;

class CustomerPurgeService
{
    public function queue(
        Customer $customer,
        string $mode, // 'account' | 'content'
        ?int $requestedBy = null,
        ?string $reason = null,
        ?\DateTimeInterface $scheduledFor = null
    ): CustomerPurge
    {
        // Avoid duplicates while one is pending
        $existing = CustomerPurge::where('customer_id',$customer->id)
            ->whereIn('status',['queued','running'])
            ->latest('id')
            ->first();

        if ($existing) return $existing;

        $purge = CustomerPurge::create([
            'customer_id'   => $customer->id,
            'mode'          => $mode,
            'status'        => 'queued',
            'requested_by'  => $requestedBy,
            'scheduled_for' => $scheduledFor,
            'metrics'       => ['reason' => $reason],
        ]);

        $job = new PurgeCustomerJob($purge->id);
        if ($scheduledFor) {
            $delay = now()->diffInSeconds($scheduledFor, false);
            if ($delay > 0) $job->delay($delay);
        }
        dispatch($job);

        return $purge;
    }
}
