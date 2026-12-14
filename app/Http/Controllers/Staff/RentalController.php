<?php

namespace App\Http\Controllers\Staff;

use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\ProcessHandoverRequest;
use App\Http\Requests\Staff\ProcessReturnRequest;
use App\Http\Requests\Staff\StoreAdditionalChargeRequest;
use App\Models\AdditionalCharge;
use App\Models\Rental;
use App\Services\RentalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

        return view('staff.rentals.index', compact('rentals', 'statuses', 'filters'));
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

        $lateFeeEstimate = $rental->status === RentalStatus::Ongoing
            ? $this->rentalService->calculateLateFeeEstimate($rental)
            : null;

        return view('staff.rentals.show', compact('rental', 'lateFeeEstimate'));
    }

    public function handover(ProcessHandoverRequest $request, Rental $rental): RedirectResponse
    {
        try {
            $this->rentalService->handover(
                $rental,
                $request->user(),
                $request->validated(),
                $request->file('images', [])
            );
        } catch (ValidationException $exception) {
            return redirect()
                ->route('staff.rentals.show', $rental)
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Gagal memproses serah terima.');
        }

        return redirect()
            ->route('staff.rentals.show', $rental)
            ->with('success', 'Serah terima kendaraan dan inspeksi sebelum sewa berhasil dicatat.');
    }

    public function completeReturn(ProcessReturnRequest $request, Rental $rental): RedirectResponse
    {
        try {
            $this->rentalService->completeReturn(
                $rental,
                $request->user(),
                $request->validated(),
                $request->file('images', [])
            );
        } catch (ValidationException $exception) {
            return redirect()
                ->route('staff.rentals.show', $rental)
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Gagal memproses pengembalian.');
        }

        return redirect()
            ->route('staff.rentals.show', $rental)
            ->with('success', 'Pengembalian kendaraan dan inspeksi sesudah sewa selesai dicatat. Pemesanan ditandai Selesai.');
    }

    public function storeCharge(StoreAdditionalChargeRequest $request, Rental $rental): RedirectResponse
    {
        try {
            $this->rentalService->addAdditionalCharge($rental, $request->user(), $request->validated());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('staff.rentals.show', $rental)
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Gagal mencatat biaya tambahan.');
        }

        return redirect()
            ->route('staff.rentals.show', $rental)
            ->with('success', 'Biaya tambahan berhasil dicatat.');
    }

    public function markChargePaid(Request $request, Rental $rental, AdditionalCharge $charge): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'max:50'],
        ]);

        $this->rentalService->markChargePaid(
            $rental,
            $charge,
            (string) ($validated['payment_method'] ?? 'cash')
        );

        return redirect()
            ->route('staff.rentals.show', $rental)
            ->with('success', 'Biaya tambahan berhasil ditandai lunas.');
    }
}
