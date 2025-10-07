<?php

namespace App\Http\Controllers\API\V1\Customer;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cache as CacheFacade;
use App\Http\Middleware\CacheApiResponse;

class CacheController extends Controller
{
    /**
     * Clear all API cache entries for the given customer.
     * Route uses {customer:username} binding.
     */
    public function clear(Request $request)
    {
        $customer = $request->user('customer');
        CacheApiResponse::clearForSlug($customer->username);

        return response()->json([
            'ok'      => true,
            'message' => "API cache cleared for customer '{$customer->username}'.",
        ]);
    }
}
