<?php

namespace App\Services;

use Exception;
use App\Services\GA4Service;
use App\Models\GA4Report;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GA4DatabaseSync
{
    private GA4Service $ga;

    public function __construct(GA4Service $ga)
    {
        $this->ga = $ga;
    }

    public function sync(?string $startDate = null, ?string $endDate = null): array
    {
        $today = Carbon::today()->format('Y-m-d');

        if ($startDate === null) {
            $lastSyncEnd = Cache::get('ga4_last_sync_end', Carbon::yesterday()->format('Y-m-d'));
            $calculatedStart = Carbon::parse($lastSyncEnd)->addDay()->format('Y-m-d');
            $startDate = ($lastSyncEnd === $today) ? $today : $calculatedStart;
            Log::debug("Auto-calculated startDate: {$startDate} (last sync was {$lastSyncEnd})");
        } elseif ($startDate === 'yesterday') {
            $startDate = Carbon::yesterday()->format('Y-m-d');
        }

        if ($endDate === null || $endDate === 'today') {
            $endDate = $today;
        }

        if (Carbon::parse($startDate) > Carbon::parse($endDate)) {
            $message = 'No new data to sync (up to date).';
            Log::info($message);
            return ['success' => true, 'records' => 0, 'message' => $message, 'timestamp' => now()];
        }

        try {
            $data = $this->ga->runReport(
                $startDate,
                $endDate,
                ['eventCount', 'screenPageViews', 'sessions'],
                ['date', 'pagePath', 'eventName']
            );

            $merged = [];
            foreach ($data['rows'] ?? [] as $row) {
                $date = Carbon::parse($row['dimensionValues'][0]['value'])->toDateString();
                $fullPath = $row['dimensionValues'][1]['value'];
                $parts = explode('/', trim($fullPath, '/'));
                if (isset($parts[0]) && $parts[0] === 'customer') {
                    array_shift($parts);
                }
                $customerSlug = $parts[0] ?? '';
                $event = strtolower($row['dimensionValues'][2]['value']);
                $key = "$date|$customerSlug";

                $scrollCount = ($event === 'scroll') ? (int)$row['metricValues'][0]['value'] : 0;
                $clickCount = ($event === 'click') ? (int)$row['metricValues'][2]['value'] : 0;

                if (!isset($merged[$key])) {
                    $merged[$key] = [
                        'date' => $date,
                        'customer_slug' => $customerSlug,
                        'event_names' => [$event],
                        'event_count' => (int)$row['metricValues'][0]['value'],
                        'page_views' => (int)$row['metricValues'][1]['value'],
                        'sessions' => (int)$row['metricValues'][2]['value'],
                        'scroll_count' => $scrollCount,
                        'click_count' => $clickCount
                    ];
                } else {
                    $merged[$key]['event_count'] += (int)$row['metricValues'][0]['value'];
                    $merged[$key]['page_views'] += (int)$row['metricValues'][1]['value'];
                    $merged[$key]['sessions'] += (int)$row['metricValues'][2]['value'];
                    $merged[$key]['scroll_count'] += $scrollCount;
                    $merged[$key]['click_count'] += $clickCount;
                    if (!in_array($event, $merged[$key]['event_names'], true)) {
                        $merged[$key]['event_names'][] = $event;
                    }
                }
            }

            foreach ($merged as $row) {
                GA4Report::updateOrCreate(
                    [
                        'date' => $row['date'],
                        'customer_slug' => $row['customer_slug']
                    ],
                    [
                        'event_names' => implode(', ', $row['event_names']),
                        'event_count' => $row['event_count'],
                        'page_views' => $row['page_views'],
                        'sessions' => $row['sessions'],
                        'scroll_count' => $row['scroll_count'],
                        'click_count' => $row['click_count']
                    ]
                );
            }

            Cache::forever('ga4_last_sync_end', $today);
            Log::info("GA4 sync completed. Records: " . count($merged) . " from {$startDate} to {$endDate}");

            return ['success' => true, 'records' => count($merged), 'timestamp' => now()];
        } catch (Exception $e) {
            Log::error("GA4 sync failed: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
