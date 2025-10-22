<?php

namespace App\Http\Controllers\Web\Admin\Analytics;

use App\Http\Controllers\Controller;
use App\Models\GA4Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GoogleAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        // Check if it's an AJAX request
        if ($request->ajax()) {
            return $this->filter($request);
        }

        // For initial page load, show all data
        $reports = GA4Report::orderBy('date', 'desc')
            ->orderBy('page_views', 'desc')
            ->get();
        $startDate = null;
        $endDate = null;
        $hasDateFilter = false;

        return view('admin.google-analytics.index', compact('reports', 'startDate', 'endDate', 'hasDateFilter'));
    }

    public function filter(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $hasDateFilter = !empty($startDate) && !empty($endDate);

        if ($hasDateFilter) {
            // Get merged data grouped by customer_slug for filtered view
            $reports = GA4Report::whereBetween('date', [$startDate, $endDate])
                ->select([
                    'customer_slug',
                    DB::raw('MIN(date) as start_date'),
                    DB::raw('MAX(date) as end_date'),
                    DB::raw('COUNT(DISTINCT date) as days_count'),
                    DB::raw('SUM(page_views) as total_page_views'),
                    DB::raw('SUM(scroll_count) as total_scroll_count'),
                    DB::raw('SUM(click_count) as total_click_count'),
                    DB::raw('SUM(event_count) as total_event_count'),
                    DB::raw('SUM(sessions) as total_sessions')
                ])
                ->groupBy('customer_slug')
                ->orderBy('total_page_views', 'desc')
                ->get();
        } else {
            // Show all individual records
            $reports = GA4Report::orderBy('date', 'desc')
                ->orderBy('page_views', 'desc')
                ->get();
        }

        // Return JSON response for AJAX
        return response()->json([
            'success' => true,
            'hasDateFilter' => $hasDateFilter,
            'summary' => $this->getSummaryHtml($reports, $hasDateFilter, $startDate, $endDate),
            'html' => $this->getTableHtml($reports, $hasDateFilter),
            'total_records' => $reports->count(),
            'total_page_views' => number_format($hasDateFilter ? $reports->sum('total_page_views') : $reports->sum('page_views')),
            'total_scrolls' => number_format($hasDateFilter ? $reports->sum('total_scroll_count') : $reports->sum('scroll_count')),
        ]);
    }

    private function getSummaryHtml($reports, $hasDateFilter, $startDate, $endDate)
    {
        $html = '<div class="row mb-4">';

        // Card 1: Records/Customers
        $html .= '<div class="col-md-' . ($hasDateFilter ? '2' : '3') . '">';
        $html .= '<div class="card bg-light">';
        $html .= '<div class="card-body text-center">';
        $html .= '<h5 class="card-title">' . number_format($reports->count()) . '</h5>';
        $html .= '<p class="card-text text-muted">' . ($hasDateFilter ? 'Customers' : 'Total Records') . '</p>';
        $html .= '</div></div></div>';

        // Card 2: Unique Customers/Total Days
        $html .= '<div class="col-md-' . ($hasDateFilter ? '2' : '3') . '">';
        $html .= '<div class="card bg-light">';
        $html .= '<div class="card-body text-center">';
        $html .= '<h5 class="card-title">';
        if ($hasDateFilter) {
            $html .= number_format($reports->sum('days_count'));
        } else {
            $html .= number_format($reports->unique('customer_slug')->count());
        }
        $html .= '</h5>';
        $html .= '<p class="card-text text-muted">' . ($hasDateFilter ? 'Total Days' : 'Unique Customers') . '</p>';
        $html .= '</div></div></div>';

        // Card 3: Page Views
        $html .= '<div class="col-md-' . ($hasDateFilter ? '2' : '3') . '">';
        $html .= '<div class="card bg-light">';
        $html .= '<div class="card-body text-center">';
        $html .= '<h5 class="card-title">';
        if ($hasDateFilter) {
            $html .= number_format($reports->sum('total_page_views'));
        } else {
            $html .= number_format($reports->sum('page_views'));
        }
        $html .= '</h5>';
        $html .= '<p class="card-text text-muted">Total Page Views</p>';
        $html .= '</div></div></div>';

        // Card 4: Scrolls
        $html .= '<div class="col-md-' . ($hasDateFilter ? '2' : '3') . '">';
        $html .= '<div class="card bg-light">';
        $html .= '<div class="card-body text-center">';
        $html .= '<h5 class="card-title">';
        if ($hasDateFilter) {
            $html .= number_format($reports->sum('total_scroll_count'));
        } else {
            $html .= number_format($reports->sum('scroll_count'));
        }
        $html .= '</h5>';
        $html .= '<p class="card-text text-muted">Total Scrolls</p>';
        $html .= '</div></div></div>';

        if ($hasDateFilter) {
            // Card 5: Avg Days/Customer
            $html .= '<div class="col-md-2">';
            $html .= '<div class="card bg-light">';
            $html .= '<div class="card-body text-center">';
            $html .= '<h5 class="card-title">';
            if ($reports->count() > 0) {
                $html .= number_format($reports->sum('days_count') / $reports->count(), 1);
            } else {
                $html .= '0';
            }
            $html .= '</h5>';
            $html .= '<p class="card-text text-muted">Avg /Customer</p>';
            $html .= '</div></div></div>';

            // Card 6: Total Clicks
            $html .= '<div class="col-md-2">';
            $html .= '<div class="card bg-light">';
            $html .= '<div class="card-body text-center">';
            $html .= '<h5 class="card-title">' . number_format($reports->sum('total_click_count')) . '</h5>';
            $html .= '<p class="card-text text-muted">Total Clicks</p>';
            $html .= '</div></div></div>';
        }

        $html .= '</div>';

        return $html;
    }

    private function getTableHtml($reports, $hasDateFilter)
    {
        $html = '<table id="ga4Table" class="table table-striped table-bordered" style="width:100%;">';
        $html .= '<thead><tr>';

        if ($hasDateFilter) {
            $html .= '<th>Customer Slug</th>';
            $html .= '<th>Date Range</th>';
            $html .= '<th>Days</th>';
            $html .= '<th>Page Views</th>';
            $html .= '<th>Scroll Count</th>';
        } else {
            $html .= '<th>Date</th>';
            $html .= '<th>Customer Slug</th>';
            $html .= '<th>Page Views</th>';
            $html .= '<th>Scroll Count</th>';
        }

        $html .= '</tr></thead><tbody>';

        if ($reports->isEmpty()) {
            $html .= '</tbody></table>';
            $html .= '<div class="text-center py-4">';
            $html .= '<i class="fas fa-inbox fa-3x text-muted mb-3"></i>';
            $html .= '<h5 class="text-muted">No data found</h5>';
            $html .= '<p class="text-muted">No analytics data available for the selected criteria.</p>';
            $html .= '</div>';
        } else {
            if ($hasDateFilter) {
                foreach ($reports as $report) {
                    $html .= '<tr>';
                    $html .= '<td><strong>' . $report->customer_slug . '</strong></td>';
                    $html .= '<td>' . \Carbon\Carbon::parse($report->start_date)->format('M j, Y') . ' - ' . \Carbon\Carbon::parse($report->end_date)->format('M j, Y') . '</td>';
                    $html .= '<td><span class="badge bg-primary">' . $report->days_count . ' days</span></td>';
                    $html .= '<td>' . number_format($report->total_page_views) . '</td>';
                    $html .= '<td>' . number_format($report->total_scroll_count) . '</td>';
                    $html .= '</tr>';
                }
            } else {
                foreach ($reports as $report) {
                    $html .= '<tr>';
                    $html .= '<td>' . \Carbon\Carbon::parse($report->date)->format('M j, Y') . '</td>';
                    $html .= '<td><strong>' . $report->customer_slug . '</strong></td>';
                    $html .= '<td>' . number_format($report->page_views) . '</td>';
                    $html .= '<td>' . number_format($report->scroll_count) . '</td>';
                    $html .= '</tr>';
                }
            }
            $html .= '</tbody></table>';
        }

        return $html;
    }
}
