<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AdditionalCharge;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $verifiedPaymentsTotal = (float) Payment::query()
            ->where('status', PaymentStatus::Verified->value)
            ->sum('amount');

        $paidAdditionalChargesTotal = (float) AdditionalCharge::query()
            ->where('is_paid', true)
            ->sum('amount');

        $stats = [
            'total_vehicles' => Vehicle::query()->count(),
            'total_customers' => User::query()->where('role', UserRole::Customer->value)->count(),
            'total_staff' => User::query()->where('role', UserRole::Staff->value)->count(),
            'total_bookings' => Booking::query()->count(),
            'active_rentals' => Rental::query()->where('status', RentalStatus::Ongoing->value)->count(),
            'pending_payments' => Payment::query()->where('status', PaymentStatus::Pending->value)->count(),
            'total_revenue' => $verifiedPaymentsTotal + $paidAdditionalChargesTotal,
        ];

        return view('admin.dashboard', compact('stats'));
    }
}
