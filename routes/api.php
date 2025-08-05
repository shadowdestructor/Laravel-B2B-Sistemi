<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\UserController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user()->load('company');
    });

    // Company Management (Super Admin only)
    Route::middleware('role:super_admin')->group(function () {
        Route::apiResource('companies', CompanyController::class);
    });

    // Orders Management
    Route::apiResource('orders', OrderController::class);
    Route::post('orders/{order}/approve', [OrderController::class, 'approve']);
    Route::post('orders/{order}/reject', [OrderController::class, 'reject']);
    Route::post('orders/{order}/ship', [OrderController::class, 'ship']);

    // Quotes Management
    Route::apiResource('quotes', App\Http\Controllers\Api\QuoteController::class);
    Route::post('quotes/{quote}/send', [App\Http\Controllers\Api\QuoteController::class, 'send']);
    Route::post('quotes/{quote}/accept', [App\Http\Controllers\Api\QuoteController::class, 'accept']);
    Route::post('quotes/{quote}/reject', [App\Http\Controllers\Api\QuoteController::class, 'reject']);
    Route::post('quotes/{quote}/convert-to-order', [App\Http\Controllers\Api\QuoteController::class, 'convertToOrder']);

    // Products Management
    Route::apiResource('products', ProductController::class);
    Route::post('products/bulk-import', [ProductController::class, 'bulkImport']);
    Route::get('products/import-template', [ProductController::class, 'downloadTemplate']);
    Route::post('products/{product}/update-stock', [ProductController::class, 'updateStock']);
    Route::get('categories', [ProductController::class, 'categories']);

    // Users Management
    Route::apiResource('users', UserController::class);

    // Payments Management
    Route::apiResource('payments', App\Http\Controllers\Api\PaymentController::class);
    Route::post('payments/{payment}/confirm', [App\Http\Controllers\Api\PaymentController::class, 'confirm']);
    Route::post('payments/{payment}/fail', [App\Http\Controllers\Api\PaymentController::class, 'fail']);

    // Two-Factor Authentication
    Route::prefix('two-factor')->name('two-factor.')->group(function () {
        Route::post('/setup', [App\Http\Controllers\TwoFactorController::class, 'setup']);
        Route::post('/enable', [App\Http\Controllers\TwoFactorController::class, 'enable']);
        Route::post('/disable', [App\Http\Controllers\TwoFactorController::class, 'disable']);
        Route::post('/verify', [App\Http\Controllers\TwoFactorController::class, 'verify']);
        Route::post('/recovery-codes', [App\Http\Controllers\TwoFactorController::class, 'regenerateRecoveryCodes']);
    });

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('sales', [App\Http\Controllers\Api\ReportController::class, 'salesReport']);
        Route::get('financial', [App\Http\Controllers\Api\ReportController::class, 'financialReport']);
        Route::get('orders', [App\Http\Controllers\Api\ReportController::class, 'orderReport']);
        Route::get('products', [App\Http\Controllers\Api\ReportController::class, 'productReport']);
        Route::get('customers', [App\Http\Controllers\Api\ReportController::class, 'customerReport']);
        Route::get('payments', [App\Http\Controllers\Api\ReportController::class, 'paymentReport']);
        Route::post('export', [App\Http\Controllers\Api\ReportController::class, 'exportReport']);
    });

    // Dashboard & Reports
    Route::get('dashboard/stats', [App\Http\Controllers\Api\ReportController::class, 'dashboardStats']);
});
