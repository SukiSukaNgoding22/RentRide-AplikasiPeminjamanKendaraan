<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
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
        $filters = $request->only(['search', 'status']);
        $bookings = $this->bookingService->listForAdmin($filters);
        $statuses = BookingStatus::cases();

        return view('admin.bookings.index', compact('bookings', 'statuses', 'filters'));
    }

    public function show(Booking $booking): View
    {
        $this->bookingService->expireOverdueBookings($booking->vehicle_id);
        $booking->refresh();
        $booking->load(['user', 'vehicle.category', 'vehicle.primaryImage', 'payments.verifier', 'rental']);

        return view('admin.bookings.show', compact('booking'));
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        try {
            $this->bookingService->cancelByAdmin($booking);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.bookings.show', $booking)
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Pemesanan tidak dapat dibatalkan.');
        }

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('success', 'Pemesanan '.$booking->booking_code.' berhasil dibatalkan oleh admin.');
    }
}
