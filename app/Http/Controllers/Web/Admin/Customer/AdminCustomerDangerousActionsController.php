<?php

namespace App\Http\Controllers\Web\Admin\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\CustomerPurgeService;
use App\Models\CustomerPurge;
use App\Models\Customer;

class AdminCustomerDangerousActionsController extends Controller
{
    public function deleteAccount(Request $request, CustomerPurgeService $purgeService, int $id)
    {
        $customer = Customer::find($id);
        if (! $customer) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
            }
            return redirect()->back()->with('error', 'Customer not found.');
        }

        $existing = CustomerPurge::where('customer_id', $customer->id)
            ->whereIn('status', ['queued','running'])
            ->latest('id')
            ->first();

        if ($existing) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status'   => false,
                    'message'  => "A purge is already {$existing->status} (ID #{$existing->id}).",
                    'purge_id' => $existing->id,
                ], 409);
            }
            return redirect()->back()->with('info', "A purge is already {$existing->status} (ID #{$existing->id}).");
        }

        $delayDays = (int) $request->query('grace_days', (int) env('PURGE_GRACE_DAYS', 0));
        $scheduled = $delayDays > 0 ? now()->addDays($delayDays) : null;

        $purge = $purgeService->queue(
            $customer, 'account', $request->user('admin')?->id, null, $scheduled // reason removed
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status'        => true,
                'message'       => $scheduled
                    ? "Account deletion scheduled for {$scheduled->toDateTimeString()}."
                    : 'Account deletion queued.',
                'purge_id'      => $purge->id,
                'queued_status' => $purge->status,
                'scheduled_for' => $purge->scheduled_for,
            ], 202);
        }

        $msg = $scheduled
            ? "Account deletion scheduled for {$scheduled->toDateTimeString()} (purge #{$purge->id})."
            : "Account deletion queued (purge #{$purge->id}).";

        return redirect()->back()->with('success', $msg);
    }


    public function deleteContent(Request $request, CustomerPurgeService $purgeService, int $id)
    {
        $customer = Customer::find($id);
        if (! $customer) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'Customer not found.'], 404);
            }
            return redirect()->back()->with('error', 'Customer not found.');
        }

        $existing = CustomerPurge::where('customer_id', $customer->id)
            ->whereIn('status', ['queued','running'])
            ->latest('id')
            ->first();

        if ($existing) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status'   => false,
                    'message'  => "A purge is already {$existing->status} (ID #{$existing->id}).",
                    'purge_id' => $existing->id,
                ], 409);
            }
            return redirect()->back()->with('info', "A purge is already {$existing->status} (ID #{$existing->id}).");
        }

        $delayDays = (int) $request->query('grace_days', (int) env('PURGE_GRACE_DAYS', 0));
        $scheduled = $delayDays > 0 ? now()->addDays($delayDays) : null;

        $purge = $purgeService->queue(
            $customer, 'content', $request->user('admin')?->id, null, $scheduled // reason removed
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status'        => true,
                'message'       => $scheduled
                    ? "Content deletion scheduled for {$scheduled->toDateTimeString()}."
                    : 'Content deletion queued.',
                'purge_id'      => $purge->id,
                'queued_status' => $purge->status,
                'scheduled_for' => $purge->scheduled_for,
            ], 202);
        }

        $msg = $scheduled
            ? "Content deletion scheduled for {$scheduled->toDateTimeString()} (purge #{$purge->id})."
            : "Content deletion queued (purge #{$purge->id}).";

        return redirect()->back()->with('success', $msg);
    }


    public function showPurgeStatus(int $purgeId)
    {
        $purge = CustomerPurge::find($purgeId);
        if (! $purge) {
            return response()->json([
                'status'  => false,
                'message' => 'Purge not found.',
            ], 404);
        }

        return response()->json([
            'id'            => $purge->id,
            'customer_id'   => $purge->customer_id,
            'mode'          => $purge->mode,
            'status'        => $purge->status,              // queued|running|completed|failed|canceled
            'phase'         => $purge->phase ?? null,        // optional
            'progress'      => (int) ($purge->progress ?? 0),
            'scheduled_for' => $purge->scheduled_for,
            'started_at'    => $purge->started_at,
            'finished_at'   => $purge->finished_at,
            'metrics'       => $purge->metrics,
            'error'         => $purge->error,
        ]);
    }




    public function cancelPurge(Request $request, int $purgeId)
    {
        $purge = CustomerPurge::find($purgeId);
        if (! $purge) {
            return response()->json([
                'status'  => false,
                'message' => 'Purge not found.',
            ], 404);
        }

        if ($purge->status !== 'queued') {
            return response()->json([
                'status'  => false,
                'message' => 'Purge cannot be canceled (status: '.$purge->status.').',
            ], 422);
        }

        $purge->update(['status' => 'canceled']);

        return response()->json([
            'status'   => true,
            'message'  => 'Purge canceled.',
            'purge_id' => $purge->id,
        ]);
    }


    /** BC alias: old route points here; delegate to deleteContent() */
    public function queueContent(Request $request, \App\Services\CustomerPurgeService $purgeService, int $id)
    {
        return $this->deleteContent($request, $purgeService, $id);
    }

    /** BC alias: old route points here; delegate to deleteAccount() */
    public function queueAccount(Request $request, \App\Services\CustomerPurgeService $purgeService, int $id)
    {
        return $this->deleteAccount($request, $purgeService, $id);
    }
}
