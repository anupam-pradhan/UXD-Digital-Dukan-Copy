<?php

namespace App\Http\Controllers\Web\Admin\Analytics;

use App\Http\Controllers\Controller;
use App\Models\GA4Report;
use Illuminate\Http\Request;

class GoogleAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        // Optional: filter by date
        $startDate = $request->input('start_date', now()->subDays(7)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $reports = GA4Report::whereBetween('date', [$startDate, $endDate])
            ->orderBy('page_views', 'desc')
            ->get();

        return view('admin.google-analytics.index', compact('reports', 'startDate', 'endDate'));
    }
}
