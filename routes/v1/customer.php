<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\Auth\CustomerAuthController;
use App\Http\Controllers\API\V1\Customer\CustomerController;
use App\Http\Controllers\API\V1\Customer\CustomerProductController;
use App\Http\Controllers\API\V1\Customer\CategoryController;
use App\Http\Controllers\API\V1\Auth\CustomerTokenController;
use App\Http\Controllers\API\V1\Customer\CacheController;
use App\Http\Controllers\API\V1\Customer\ProductContentController;

// use Illuminate\Support\Facades\Log;
// use App\Models\Customer; // Assuming you have a Customer model

Route::prefix('v1/customer')->group(function () {

    Route::get('/', fn() => response()->json(['message' => 'Customer API Home']));

    // Route::get('/test', function(){
    //     $customer = Customer::find(1);
    //     $customer->assignRole('Customer');
    // });

    // Route::middleware('cache.api')->get('/products', [ProductController::class, 'index']);

    Route::prefix('/auth')->group(function () {
        Route::post('/login',   [CustomerAuthController::class, 'login']);
        Route::post('/refresh', [CustomerTokenController::class, 'refresh']);
        Route::post('/logout',  [CustomerTokenController::class, 'logout'])->middleware('auth:customer');


        Route::middleware(['auth:customer', 'role:Customer'])->group(function () {
            Route::get('/me', [CustomerTokenController::class, 'me'])
                ->name('customer.me');

            Route::get('/categories', [CategoryController::class, 'show'])
                ->name('customer.categories');
            Route::put('/categories/create', [CategoryController::class, 'create'])
                ->name('customer.categories.create');

            Route::put('/categories/update/{id}', [CategoryController::class, 'update'])
                ->where('id', '[0-9]+')
                ->name('customer.categories.update');
            Route::delete('/categories/delete/{id}', [CategoryController::class, 'destroy'])
                ->where('id', '[0-9]+')
                ->name('customer.categories.delete');

            Route::patch('/categories/hide-show/{id}', [CategoryController::class, 'toggleVisibility'])
                ->where('id', '[0-9]+')
                ->name('customer.categories.hide-show');

            Route::put('/categories/reorder', [CategoryController::class, 'reorder'])
                ->where('id', '[0-9]+')
                ->name('customer.categories.reorder');

            Route::get('/products', [CustomerProductController::class, 'fetch'])
                ->name('customer.products.fetch');

            Route::get('/products/pinned', [CustomerProductController::class, 'fetchPinned'])
                ->name('customer.products.pinned');
            Route::post('/products/pinned/reorder', [CustomerProductController::class, 'reorderPinned'])
                ->name('customer.products.pinned.reorder');

            Route::patch('/products/{id}/status', [CustomerProductController::class, 'changeStatus'])
                ->where('id', '[0-9]+')
                ->name('customer.products.update.status');

            Route::patch('/products/{id}/stock', [CustomerProductController::class, 'updateStock'])
                ->where('id', '[0-9]+')
                ->name('customer.products.update.stock');
            Route::patch('/products/{id}/pin', [CustomerProductController::class, 'setPin'])
                ->where('id', '[0-9]+')
                ->name('customer.products.pin');

            Route::post('/products/reorder/category', [CustomerProductController::class, 'reorderCategoryBasedProduct'])
                ->name('customer.products.reorder.category');

            Route::post('/products/create', [CustomerProductController::class, 'create'])
                ->name('customer.products.create');
            Route::post('/products/{id}/select', [CustomerProductController::class, 'select'])
                ->where('id', '[0-9]+')
                ->name('customer.products.select');
            Route::post('/products/{id}/update', [CustomerProductController::class, 'update'])
                ->where('id', '[0-9]+')
                ->name('customer.products.update');
            Route::delete('/products/{id}/delete', [CustomerProductController::class, 'destroy' ])
                ->where('id', '[0-9]+')
                ->name('customer.products.delete');

            Route::post('/products/content/generate', [ProductContentController::class, 'generate'])
                ->name('customer.products.content.generate');


            Route::get('/profile', [CustomerController::class, 'fetchProfile'])->name('customer.profile');
            Route::post('/profile', [CustomerController::class, 'updateProfile'])->name('customer.profile.update');


            Route::get('/theme', [CustomerController::class, 'Theme'])
                ->name('customer.theme');
            Route::post('/theme/change/logo', [CustomerController::class, 'ChangeLogo'])
                ->name('customer.theme.change.logo');
            Route::post('/theme/remove/logo', [CustomerController::class, 'RemoveLogo'])
                ->name('customer.theme.remove.logo');
            Route::patch('/theme/change/header', [CustomerController::class, 'ChangeHeaderTemplate'])
                ->name('customer.theme.change.header');
            Route::patch('/theme/change/product', [CustomerController::class, 'ChangeProductTemplate'])
                ->name('customer.theme.change.product');
            Route::post('/theme/change/cover', [CustomerController::class, 'ManageCovers'])
                ->name('customer.theme.change.cover');
            Route::post('/theme/order/cover', [CustomerController::class, 'orderCovers'])
                ->name('customer.theme.order.cover');

            Route::get('/settings', [CustomerController::class, 'fetchSettings'])
                ->name('customer.settings');
            Route::post('/settings', [CustomerController::class, 'updateSettings'])
                ->name('customer.settings.update');

            Route::post('/cache/clear', [CacheController::class, 'clear'])
                ->name('customer.cache.clear');

            // Route::post('/products/create', function(){

            //     Log::debug('INCOMING CT', ['ct' => request()->header('content-type')]);
            // });

            Route::post('/products/test-image-upload', [CustomerProductController::class, 'TestUploadImages']);

        });

    });








    Route::middleware('cache.api')->group(function () {

        Route::get('/hello', fn() => response()->json(['message' => 'Hello from Customer API!']))
            ->name('customer.hello');

        Route::get('/{slug}', [CustomerController::class, 'index'])
            ->where('slug', '[A-Za-z0-9\-]+')
            ->name('customer.store');

        Route::get('/{slug}/categories', [CategoryController::class, 'index'])
            ->where('slug', '[A-Za-z0-9\-]+')
            ->name('customer.categories');

        Route::get('/{slug}/products', [CustomerProductController::class, 'index'])
            ->where('slug', '[A-Za-z0-9\-]+')
            ->name('customer.products');

        Route::get('/{slug}/products/{productSlug}', [CustomerProductController::class, 'show'])
            ->where(['slug' => '[A-Za-z0-9\-]+', 'productSlug' => '[A-Za-z0-9\-]+'])
            ->name('customer.product.show');

        // Route::post('/{slug}/login', [CustomerAuthController::class, 'login'])
        //     ->where(['slug' => '[A-Za-z0-9\-]+'])
        //     ->name('customer.login');

        // Route::post('/customer/auth/refresh', [CustomerTokenController::class, 'refresh']);
        // Route::post('/customer/auth/logout',  [CustomerTokenController::class, 'logout'])->middleware('auth:sanctum');

    });










    Route::post('/login', [CustomerAuthController::class, 'login']);


    Route::middleware(['auth:customer', 'role:Customer'])->get('/dashboard', function () {
        return response()->json(['message' => 'Customer Dashboard']);
    });



});
