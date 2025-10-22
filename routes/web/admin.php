<?php

use App\Http\Controllers\Web\Admin\Analytics\GoogleAnalyticsController;
use Illuminate\Support\Facades\Route;
// use App\Http\Controllers\API\V1\Auth\AdminAuthController;
// use App\Http\Controllers\API\V1\Admin\AdminManagementController;
use App\Http\Controllers\Web\Admin\AdminAuthController;
use App\Http\Controllers\Web\Admin\Management\ManagementController;
use App\Http\Controllers\Web\Admin\Product\ProductController;
use App\Http\Controllers\Web\Admin\Customer\CustomerController;
use App\Http\Controllers\Web\Admin\Subscription\SubscriptionController;
use App\Http\Controllers\Web\Admin\Industry\IndustryController;

use App\Http\Controllers\Web\Admin\Customer\AdminCustomerDangerousActionsController;


// Route::get('/admin', AdminAuthController::class, 'login')->name('admin.login' );
Route::prefix('admin')->group(function () {
    // Route::get('/', [AdminAuthController::class, 'login'])->name('admin.login');
    // Route::get('/login', [AdminAuthController::class, 'login']);

    Route::middleware('guest:admin')->group(function () {
        Route::get('/', [AdminAuthController::class, 'login'])->name('login');
        Route::get('/login', [AdminAuthController::class, 'login'])->name('admin.login');
        Route::post('/login', [AdminAuthController::class, 'loginSubmit'])->name('admin.login.submit');
    });

    Route::middleware('auth:admin')->name('admin.')->group(function () {
        Route::get('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::middleware('role:Super Admin|Support')->group(function () {
            Route::get('/dashboard', function () {
                return view('admin.dashboard', ['pageTitle' => 'Dashboard']);
            })->name('dashboard');

            // Route::get('/dashboard/reports', function () {
            //     return "Dashboard reports";
            // })->name('dashboard.reports');

            Route::get('/management/admins', [ManagementController::class, 'fetchAdmins'])->name('management.admins');
            Route::get('/management/admins/edit/{id}', function ($id) {
                return "Edit Admin with ID: $id";
            })->name('management.edit');
            Route::delete('/management/admins/delete/{id}', function ($id) {
                return "Delete Admin with ID: $id";
            })->name('management.delete');

            Route::get('/management/support', function () {
                return "Manage Supports";
            })->name('management.supports');


            Route::get('/products/upload-test', [ProductController::class, 'uploadFromPublic'])->name('products.upload-test');


            //Customer Route

            Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');     // list all customers
            Route::get('customers/create', [CustomerController::class, 'create'])->name('customers.create'); // show create form
            Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');    // save customer
            Route::get('customers/{id}', [CustomerController::class, 'show'])->name('customers.show');  // view single customer
            Route::get('customers/edit/{id}', [CustomerController::class, 'edit'])->name('customers.edit'); // show edit form
            Route::put('customers/{id}', [CustomerController::class, 'update'])->name('customers.update');  // update customer
            Route::delete('customers/{id}', [CustomerController::class, 'destroy'])->name('customers.destroy'); // delete customer

            // ✅ DataTable server-side
            Route::get('customers-data', [CustomerController::class, 'getCustomersData'])->name('customers.data');
            Route::get('customers/filter-options/{column}', [CustomerController::class, 'getFilterOptions']);
            Route::get('customers/reveal-password/{customer}', [CustomerController::class, 'revealPassword'])->name('customers.reveal');







            Route::post('customers/{id}/toggle-active', [CustomerController::class, 'toggleActive'])
                ->name('customers.toggle_active');

            // 🔥 Dangerous actions (Admin-triggered)
            Route::post(
                'customers/{id}/purge-content',
                [AdminCustomerDangerousActionsController::class, 'deleteContent'] // or 'queueContent'
            )->name('customers.purge_content');

            // queue delete ACCOUNT (hard-delete everything)
            Route::post(
                'customers/{id}/purge-account',
                [AdminCustomerDangerousActionsController::class, 'deleteAccount'] // or 'queueAccount'
            )->name('customers.purge_account');

            // poll status
            Route::get(
                'customers/purge-status/{purgeId}',
                [AdminCustomerDangerousActionsController::class, 'showPurgeStatus']
            )->name('customers.purge_status');

            // cancel (only when queued)
            Route::post(
                'customers/purge-cancel/{purgeId}',
                [AdminCustomerDangerousActionsController::class, 'cancelPurge']
            )->name('customers.purge_cancel');


            Route::post('customers/{customer}/copy', [CustomerController::class, 'copy'])
                ->name('customers.copy');
            Route::get('customers/copy/{id}', [CustomerController::class, 'showCopyStatus'])
                ->name('customers.copy_status');
            Route::post('customers/copy/{id}/cancel', [CustomerController::class, 'cancelCopy'])
                ->name('customers.copy_cancel');
            Route::get('customers/{customer}/copies', [CustomerController::class, 'listCopies'])
                ->name('customers.copy_list');
            Route::patch('customers/copy/{id}', [CustomerController::class, 'updateCopy'])
                ->name('customers.copy_update');
            Route::post('customers/copy/{id}/retry', [CustomerController::class, 'retryCopy'])
                ->name('customers.copy_retry');




            Route::get('subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
            Route::get('industry', [IndustryController::class, 'index'])->name('industry.index');

            Route::get('google-analytics', [GoogleAnalyticsController::class, 'index'])->name('google-analytics.index');

            Route::post('/google-analytics/filter', [GoogleAnalyticsController::class, 'filter'])->name('google-analytics.filter');
        });




        // Add more admin routes here



    });
});
