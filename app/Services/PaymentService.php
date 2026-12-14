<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Store customer bank transfer proof in private storage and mark booking pending verification.
     *
     * @throws ValidationException
     */
    public function uploadProof(Booking $booking, User $customer, UploadedFile $proofFile): Payment
    {
        abort_if($booking->user_id !== $customer->id, 403);

        $expired = false;

        $payment = DB::transaction(function () use ($booking, $proofFile, &$expired): ?Payment {
            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedBooking->status === BookingStatus::AwaitingPayment
                && $lockedBooking->expires_at !== null
                && $lockedBooking->expires_at->lte(now())
            ) {
                $lockedBooking->update(['status' => BookingStatus::Cancelled]);
                $expired = true;

                return null;
            }

            if ($lockedBooking->status !== BookingStatus::AwaitingPayment) {
                throw ValidationException::withMessages([
                    'proof' => 'Unggah bukti pembayaran hanya diperbolehkan saat status pemesanan Menunggu Pembayaran.',
                ]);
            }

            $path = $proofFile->store('payment-proofs/'.$lockedBooking->id, 'local');

            $payment = Payment::query()->create([
                'booking_id' => $lockedBooking->id,
                'amount' => $lockedBooking->total_price,
                'payment_method' => 'bank_transfer',
                'proof_path' => $path,
                'paid_at' => now(),
                'status' => PaymentStatus::Pending,
            ]);

            $lockedBooking->update([
                'status' => BookingStatus::Pending,
            ]);

            return $payment;
        });

        if ($expired || ! $payment) {
            throw ValidationException::withMessages([
                'proof' => 'Batas waktu pembayaran telah berakhir dan pemesanan otomatis dibatalkan.',
            ]);
        }

        return $payment;
    }

    /**
     * Verify a pending payment, confirm booking, and automatically create a scheduled rental.
     *
     * @throws ValidationException
     */
    public function verify(Payment $payment, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $admin): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::query()
                ->whereKey($lockedPayment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah diproses sebelumnya.',
                ]);
            }

            if ($lockedBooking->status === BookingStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'payment' => 'Pemesanan sudah dibatalkan sehingga pembayaran tidak dapat diverifikasi.',
                ]);
            }

            $lockedPayment->update([
                'status' => PaymentStatus::Verified,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $lockedBooking->update([
                'status' => BookingStatus::Confirmed,
            ]);

            Rental::query()->firstOrCreate(
                ['booking_id' => $lockedBooking->id],
                [
                    'identity_verified' => false,
                    'expected_return_at' => $lockedBooking->end_date->copy()->endOfDay(),
                    'status' => RentalStatus::Scheduled,
                ]
            );

            return $lockedPayment->refresh();
        });
    }

    /**
     * Reject a pending payment with reason and allow customer to re-upload proof.
     *
     * @throws ValidationException
     */
    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        $expiryMinutes = max(15, (int) Setting::getValue('booking_payment_expiry_minutes', 120));

        return DB::transaction(function () use ($payment, $admin, $reason, $expiryMinutes): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::query()
                ->whereKey($lockedPayment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah diproses sebelumnya.',
                ]);
            }

            $lockedPayment->update([
                'status' => PaymentStatus::Rejected,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'rejection_reason' => trim($reason),
            ]);

            if ($lockedBooking->status === BookingStatus::Pending) {
                $newExpiry = now()->addMinutes($expiryMinutes);
                $expiresAt = $lockedBooking->expires_at && $lockedBooking->expires_at->gt($newExpiry)
                    ? $lockedBooking->expires_at
                    : $newExpiry;

                $lockedBooking->update([
                    'status' => BookingStatus::AwaitingPayment,
                    'expires_at' => $expiresAt,
                ]);
            }

            return $lockedPayment->refresh();
        });
    }

    /**
     * @param  array{search?: ?string, status?: ?string}  $filters
     */
    public function listForAdmin(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Payment::query()
            ->with(['booking.user', 'booking.vehicle', 'verifier'])
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $query->whereHas('booking', function (Builder $bookingQuery) use ($term): void {
                    $bookingQuery->where('booking_code', 'like', $term)
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))
                        ->orWhereHas('vehicle', fn (Builder $v) => $v->where('name', 'like', $term));
                });
            })
            ->when(! empty($filters['status']), function (Builder $query) use ($filters): void {
                $query->where('status', (string) $filters['status']);
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }
}
