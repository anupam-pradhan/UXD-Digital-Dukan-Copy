<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\Auth\ResellerAuthController;

Route::prefix('v1/reseller')->group(function () {

    Route::post('/login', [ResellerAuthController::class, 'login']);


    Route::middleware(['auth:reseller', 'role:Reseller|Super Reseller'])->get('/dashboard', function () {
        return response()->json(['message' => 'Reseller Dashboard']);
    });


});
