<?php

use Illuminate\Support\Facades\Route;
use App\Http\Livewire\Dashboard;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'tenant'])->group(function () {
    // Two-Factor Authentication routes
    Route::prefix('two-factor')->name('two-factor.')->group(function () {
        Route::get('/setup', function () {
            return view('auth.two-factor.setup');
        })->name('setup');

        Route::get('/verify', function () {
            return view('auth.two-factor.verify');
        })->name('verify');
    });

    Route::middleware('two-factor')->group(function () {
        Route::get('/dashboard', Dashboard::class)->name('dashboard');

        // Orders
        Route::get('/orders', function () {
            return view('orders.index');
        })->name('orders.index');

        // Products
        Route::get('/products', function () {
            return view('products.index');
        })->name('products.index');

        // Companies (Super Admin only)
        Route::middleware('role:super_admin')->group(function () {
            Route::get('/companies', function () {
                return view('companies.index');
            })->name('companies.index');
        });
    });
});

require __DIR__ . '/auth.php';
