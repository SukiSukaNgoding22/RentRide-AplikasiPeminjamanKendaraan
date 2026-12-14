<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectPaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status']);
        $payments = $this->paymentService->listForAdmin($filters);
        $statuses = PaymentStatus::cases();

        return view('admin.payments.index', compact('payments', 'statuses', 'filters'));
    }

    public function show(Payment $payment): View
    {
        $payment->load(['booking.user', 'booking.vehicle.category', 'booking.rental', 'verifier']);

        $isPdf = $payment->proof_path !== null
            && str_ends_with(strtolower($payment->proof_path), '.pdf');

        return view('admin.payments.show', compact('payment', 'isPdf'));
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        try {
            $this->paymentService->verify($payment, $request->user());
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.payments.show', $payment)
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Pembayaran gagal diverifikasi.');
        }

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('success', 'Pembayaran berhasil diverifikasi. Pemesanan terkonfirmasi dan jadwal rental otomatis dibuat.');
    }

    public function reject(RejectPaymentRequest $request, Payment $payment): RedirectResponse
    {
        try {
            $this->paymentService->reject(
                $payment,
                $request->user(),
                $request->string('rejection_reason')->toString()
            );
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.payments.show', $payment)
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Pembayaran gagal ditolak.');
        }

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('success', 'Pembayaran ditolak. Customer dapat mengunggah ulang bukti pembayaran.');
    }
}
