<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentProofController extends Controller
{
    public function show(Request $request, Payment $payment): StreamedResponse
    {
        $payment->loadMissing('booking');
        $user = $request->user();

        $isAllowed = $user->isAdmin()
            || ($user->isCustomer() && $payment->booking && $payment->booking->user_id === $user->id);

        abort_unless($isAllowed, 403, 'Anda tidak memiliki izin untuk mengakses bukti pembayaran ini.');
        abort_if(empty($payment->proof_path) || ! Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }
}
