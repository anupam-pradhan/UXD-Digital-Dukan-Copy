<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::fallback(function (Request $request) {
    return response()->json([
        'success' => false,
        'code'    => 'ROUTE_NOT_FOUND',
        'message' => 'The requested API route was not found.',
    ], 404);
});
