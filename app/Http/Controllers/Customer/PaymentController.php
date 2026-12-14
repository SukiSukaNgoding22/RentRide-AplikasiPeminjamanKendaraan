<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UploadPaymentProofRequest;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    public function store(UploadPaymentProofRequest $request, Booking $booking): RedirectResponse
    {
        $this->paymentService->uploadProof(
            $booking,
            $request->user(),
            $request->file('proof')
        );

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('success', 'Bukti pembayaran berhasil diunggah dan sedang menunggu verifikasi admin.');
    }
}
