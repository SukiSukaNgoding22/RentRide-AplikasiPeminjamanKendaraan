<?php

namespace App\Http\Controllers\Customer;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService
    ) {}

    public function index(Request $request): View
    {
        $this->bookingService->expireOverdueBookings();

        $user = $request->user();

        $stats = [
            'total_bookings' => $user->bookings()->count(),
            'active_bookings' => $user->bookings()
                ->whereIn('status', [
                    BookingStatus::AwaitingPayment->value,
                    BookingStatus::Pending->value,
                    BookingStatus::Confirmed->value,
                ])
                ->count(),
            'completed_bookings' => $user->bookings()
                ->where('status', BookingStatus::Completed->value)
                ->count(),
        ];

        $recentBookings = $user->bookings()
            ->with('vehicle')
            ->latest()
            ->take(5)
            ->get();

        return view('customer.dashboard', compact('user', 'stats', 'recentBookings'));
    }
}
