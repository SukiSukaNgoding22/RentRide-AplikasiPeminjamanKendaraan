<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\VehicleCategoryController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\VehicleCatalogController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/vehicles', [VehicleCatalogController::class, 'index'])->name('vehicles.index');
Route::get('/vehicles/{vehicle}', [VehicleCatalogController::class, 'show'])->name('vehicles.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', function (Request $request) {
        return redirect()->route($request->user()->dashboardRoute());
    })->name('dashboard');

    Route::prefix('customer')
        ->name('customer.')
        ->middleware('role:customer')
        ->group(function () {
            Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');

            Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
            Route::get('/vehicles/{vehicle}/book', [CustomerBookingController::class, 'create'])->name('bookings.create');
            Route::post('/vehicles/{vehicle}/book', [CustomerBookingController::class, 'store'])->name('bookings.store');
            Route::get('/bookings/{booking}', [CustomerBookingController::class, 'show'])->name('bookings.show');
            Route::patch('/bookings/{booking}/cancel', [CustomerBookingController::class, 'cancel'])->name('bookings.cancel');
        });

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

            Route::resource('categories', VehicleCategoryController::class)->except(['show']);

            Route::resource('vehicles', VehicleController::class)->except(['show']);
            Route::patch('/vehicles/{vehicle}/images/{image}/primary', [VehicleController::class, 'setPrimaryImage'])
                ->name('vehicles.images.primary');
            Route::delete('/vehicles/{vehicle}/images/{image}', [VehicleController::class, 'destroyImage'])
                ->name('vehicles.images.destroy');

            Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
            Route::patch('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
        });

    Route::prefix('staff')
        ->name('staff.')
        ->middleware('role:staff')
        ->group(function () {
            Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');
        });
});
