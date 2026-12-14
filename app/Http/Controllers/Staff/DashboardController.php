<?php

namespace App\Http\Controllers\Staff;

use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Models\Inspection;
use App\Models\Rental;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'scheduled_rentals' => Rental::query()->where('status', RentalStatus::Scheduled->value)->count(),
            'ongoing_rentals' => Rental::query()->where('status', RentalStatus::Ongoing->value)->count(),
            'returned_rentals' => Rental::query()->where('status', RentalStatus::Returned->value)->count(),
            'total_inspections' => Inspection::query()->count(),
        ];

        $upcomingRentals = Rental::query()
            ->with(['booking.user', 'booking.vehicle'])
            ->whereIn('status', [RentalStatus::Scheduled->value, RentalStatus::Ongoing->value])
            ->latest()
            ->take(5)
            ->get();

        return view('staff.dashboard', compact('stats', 'upcomingRentals'));
    }
}
