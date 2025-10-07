<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/ping', function (Request $request) {
        $payload = [
            'success'   => true,
            'code'      => 'PONG',
            'message'   => 'OK',
            'timestamp' => now()->toIso8601String(),
            'app'       => config('app.name'),
            'env'       => app()->environment(),
            'laravel'   => app()->version(),
        ];

        $headers = [
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma'        => 'no-cache',
            'X-Request-Id'  => $request->header('X-Request-Id') ?: (string) Str::uuid(),
        ];

        return response()->json($payload, 200, $headers);
    });

    // Optional: fast LB/health checks without body
    Route::match(['HEAD'], '/ping', function (Request $request) {
        $headers = [
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma'        => 'no-cache',
        ];

        if ($request->isMethod('head')) {
            return response('', 204, $headers);
        }

        return response()->json([
            'success'   => true,
            'code'      => 'PONG',
            'message'   => 'OK',
            'timestamp' => now()->toIso8601String(),
            'app'       => config('app.name'),
            'env'       => app()->environment(),
            'laravel'   => app()->version(),
        ], 200, $headers);
    });

    Route::fallback(function (Request $request) {
        return response()->json([
            'success' => false,
            'code'    => 'ROUTE_NOT_FOUND',
            'message' => 'The requested API route was not found.',
        ], 404);
    });
});
