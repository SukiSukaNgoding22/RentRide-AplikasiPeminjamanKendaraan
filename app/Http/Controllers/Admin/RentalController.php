<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Models\Rental;
use App\Services\RentalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RentalController extends Controller
{
    public function __construct(
        private readonly RentalService $rentalService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status']);
        $rentals = $this->rentalService->listRentals($filters);
        $statuses = RentalStatus::cases();

        return view('admin.rentals.index', compact('rentals', 'statuses', 'filters'));
    }

    public function show(Rental $rental): View
    {
        $rental->load([
            'booking.user',
            'booking.vehicle.category',
            'pickupStaff',
            'returnStaff',
            'preRentalInspection.images',
            'preRentalInspection.staff',
            'postRentalInspection.images',
            'postRentalInspection.staff',
            'additionalCharges.staff',
        ]);

        return view('admin.rentals.show', compact('rental'));
    }
}
