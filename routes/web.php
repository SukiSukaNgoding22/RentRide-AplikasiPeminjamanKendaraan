<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\RentalController as AdminRentalController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VehicleCategoryController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Customer\BookingController as CustomerBookingController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\RentalController as StaffRentalController;
use App\Http\Controllers\VehicleCatalogController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/vehicles', [VehicleCatalogController::class, 'index'])->name('vehicles.index');
Route::get('/vehicles/{vehicle}', [VehicleCatalogController::class, 'show'])->name('vehicles.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:register')
        ->name('register.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', function (Request $request) {
        return redirect()->route($request->user()->dashboardRoute());
    })->name('dashboard');

    Route::get('/payments/{payment}/proof', [PaymentProofController::class, 'show'])
        ->name('payments.proof');

    Route::prefix('customer')
        ->name('customer.')
        ->middleware('role:customer')
        ->group(function () {
            Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');

            Route::get('/bookings', [CustomerBookingController::class, 'index'])->name('bookings.index');
            Route::get('/vehicles/{vehicle}/book', [CustomerBookingController::class, 'create'])->name('bookings.create');
            Route::post('/vehicles/{vehicle}/book', [CustomerBookingController::class, 'store'])
                ->middleware('throttle:booking-create')
                ->name('bookings.store');
            Route::get('/bookings/{booking}', [CustomerBookingController::class, 'show'])->name('bookings.show');
            Route::patch('/bookings/{booking}/cancel', [CustomerBookingController::class, 'cancel'])->name('bookings.cancel');
            Route::post('/bookings/{booking}/payments', [CustomerPaymentController::class, 'store'])->name('bookings.payments.store');

            Route::get('/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
            Route::put('/profile/password', [CustomerProfileController::class, 'updatePassword'])
                ->middleware('throttle:password-update')
                ->name('profile.password');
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

            Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
            Route::get('/payments/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
            Route::patch('/payments/{payment}/verify', [AdminPaymentController::class, 'verify'])->name('payments.verify');
            Route::patch('/payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');

            Route::get('/rentals', [AdminRentalController::class, 'index'])->name('rentals.index');
            Route::get('/rentals/{rental}', [AdminRentalController::class, 'show'])->name('rentals.show');

            Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');

            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');

            Route::get('/settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
        });

    Route::prefix('staff')
        ->name('staff.')
        ->middleware('role:staff')
        ->group(function () {
            Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');

            Route::get('/rentals', [StaffRentalController::class, 'index'])->name('rentals.index');
            Route::get('/rentals/{rental}', [StaffRentalController::class, 'show'])->name('rentals.show');
            Route::post('/rentals/{rental}/handover', [StaffRentalController::class, 'handover'])->name('rentals.handover');
            Route::post('/rentals/{rental}/return', [StaffRentalController::class, 'completeReturn'])->name('rentals.return');
            Route::post('/rentals/{rental}/charges', [StaffRentalController::class, 'storeCharge'])->name('rentals.charges.store');
            Route::patch('/rentals/{rental}/charges/{charge}/paid', [StaffRentalController::class, 'markChargePaid'])->name('rentals.charges.paid');
        });
});
