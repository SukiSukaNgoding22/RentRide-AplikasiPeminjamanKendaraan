<?php

namespace App\Http\Controllers\Customer;

use App\Enums\BookingStatus;
use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['status']);
        $bookings = $this->bookingService->listForCustomer($request->user(), $filters);
        $statuses = BookingStatus::cases();

        return view('customer.bookings.index', compact('bookings', 'statuses', 'filters'));
    }

    public function create(Request $request, Vehicle $vehicle): View|RedirectResponse
    {
        abort_if($vehicle->status === VehicleStatus::Inactive, 404);

        if ($vehicle->status !== VehicleStatus::Available) {
            return redirect()
                ->route('vehicles.show', $vehicle)
                ->with('error', 'Kendaraan ini sedang tidak tersedia untuk dipesan.');
        }

        $vehicle->load(['category', 'primaryImage', 'images']);

        $defaultStartDate = $request->query('start_date', now()->toDateString());
        $defaultEndDate = $request->query('end_date', now()->addDay()->toDateString());

        return view('customer.bookings.create', compact('vehicle', 'defaultStartDate', 'defaultEndDate'));
    }

    public function store(StoreBookingRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $booking = $this->bookingService->createForCustomer(
            $request->user(),
            $vehicle,
            $request->validated()
        );

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('success', 'Pemesanan berhasil dibuat dengan kode '.$booking->booking_code.'. Silakan selesaikan pembayaran sebelum batas waktu.');
    }

    public function show(Request $request, Booking $booking): View
    {
        abort_if($booking->user_id !== $request->user()->id, 403);

        $this->bookingService->expireOverdueBookings($booking->vehicle_id);
        $booking->refresh();
        $booking->load([
            'vehicle.category',
            'vehicle.primaryImage',
            'vehicle.images',
            'payments',
            'rental.additionalCharges',
            'rental.preRentalInspection',
            'rental.postRentalInspection',
        ]);

        $bankInfo = $this->bookingService->getBankTransferInfo();

        return view('customer.bookings.show', compact('booking', 'bankInfo'));
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        try {
            $this->bookingService->cancelByCustomer($booking, $request->user());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('customer.bookings.show', $booking)
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Pemesanan tidak dapat dibatalkan.');
        }

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('success', 'Pemesanan '.$booking->booking_code.' berhasil dibatalkan.');
    }
}
