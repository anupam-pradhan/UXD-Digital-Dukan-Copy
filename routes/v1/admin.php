<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\Auth\AdminAuthController;
use App\Http\Controllers\API\V1\Admin\AdminManagementController;


Route::prefix('v1/admin')->group(function () {
    Route::get('/', fn() => response()->json(['message' => 'Admin API Home']));
    Route::post('/register', [AdminAuthController::class, 'register']);
    Route::post('/login', [AdminAuthController::class, 'login']);



    // Route::middleware(['auth:admin', 'role:Super Admin'])->get('/dashboard', function () {
    //     return response()->json(['message' => 'Super Admin Dashboard']);
    // });
    Route::middleware(['auth:admin', 'role:Super Admin'])->group(function () {
        Route::get('/dashboard', function () {
            return response()->json(['message' => 'Super Admin Dashboard']);
        });

        // Add more Super Admin-only routes here
        Route::get('/all-admins', [AdminManagementController::class, 'AllAdmins']);

    });


    Route::middleware('auth:admin')->get('/me', function () {
        $user = auth('admin')->user();

        return response()->json([
            'user' => $user,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name')
        ]);
    });


});

