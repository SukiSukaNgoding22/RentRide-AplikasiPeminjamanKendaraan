<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InspectionType;
use App\Enums\RentalStatus;
use App\Models\AdditionalCharge;
use App\Models\Booking;
use App\Models\Inspection;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalService
{
    /**
     * @param  array{search?: ?string, status?: ?string}  $filters
     */
    public function listRentals(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Rental::query()
            ->with([
                'booking.user',
                'booking.vehicle.category',
                'pickupStaff',
                'returnStaff',
                'preRentalInspection',
                'postRentalInspection',
                'additionalCharges',
            ])
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $query->whereHas('booking', function (Builder $bookingQuery) use ($term): void {
                    $bookingQuery->where('booking_code', 'like', $term)
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))
                        ->orWhereHas('vehicle', fn (Builder $v) => $v->where('name', 'like', $term)->orWhere('plate_number', 'like', $term));
                });
            })
            ->when(! empty($filters['status']), function (Builder $query) use ($filters): void {
                $query->where('status', (string) $filters['status']);
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Process vehicle handover: verify renter identity, record pre-rental inspection & photos, set ongoing.
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $inspectionImages
     *
     * @throws ValidationException
     */
    public function handover(Rental $rental, User $staff, array $data, array $inspectionImages = []): Rental
    {
        return DB::transaction(function () use ($rental, $staff, $data, $inspectionImages): Rental {
            /** @var Rental $lockedRental */
            $lockedRental = Rental::query()
                ->with(['booking.user'])
                ->whereKey($rental->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRental->status !== RentalStatus::Scheduled) {
                throw ValidationException::withMessages([
                    'rental' => 'Serah terima hanya dapat diproses untuk penyewaan berstatus Terjadwal.',
                ]);
            }

            if ($lockedRental->booking?->status !== BookingStatus::Confirmed) {
                throw ValidationException::withMessages([
                    'rental' => 'Pemesanan belum berstatus Terkonfirmasi.',
                ]);
            }

            if (! empty($data['id_card_number']) && $lockedRental->booking?->user) {
                $lockedRental->booking->user->update([
                    'id_card_number' => trim((string) $data['id_card_number']),
                ]);
            }

            $pickupAt = now();
            $totalDays = max(1, (int) ($lockedRental->booking?->total_days ?? 1));

            $lockedRental->update([
                'pickup_staff_id' => $staff->id,
                'identity_verified' => true,
                'pickup_at' => $pickupAt,
                'expected_return_at' => $pickupAt->copy()->addDays($totalDays),
                'status' => RentalStatus::Ongoing,
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : $lockedRental->notes,
            ]);

            $inspection = Inspection::query()->create([
                'rental_id' => $lockedRental->id,
                'staff_id' => $staff->id,
                'inspection_type' => InspectionType::PreRental,
                'physical_condition' => trim((string) $data['physical_condition']),
                'fuel_level' => trim((string) $data['fuel_level']),
                'accessories' => isset($data['accessories']) && trim((string) $data['accessories']) !== ''
                    ? trim((string) $data['accessories'])
                    : null,
                'damage_notes' => isset($data['damage_notes']) && trim((string) $data['damage_notes']) !== ''
                    ? trim((string) $data['damage_notes'])
                    : null,
                'inspected_at' => $pickupAt,
            ]);

            $this->storeInspectionImages($inspection, $inspectionImages);

            return $lockedRental->refresh();
        });
    }

    /**
     * Calculate late return fee suggestion based on company settings.
     *
     * @return array{
     *     is_late: bool,
     *     late_minutes: int,
     *     grace_minutes: int,
     *     billable_hours: int,
     *     rate_per_hour: float,
     *     suggested_fee: float
     * }
     */
    public function calculateLateFeeEstimate(Rental $rental, ?Carbon $returnTime = null): array
    {
        $graceMinutes = max(0, (int) Setting::getValue('late_return_grace_minutes', 60));
        $ratePerHour = max(0, (float) Setting::getValue('late_fee_per_hour', 25000));
        $now = $returnTime ?? now();

        if (! $rental->expected_return_at || $now->lte($rental->expected_return_at)) {
            return [
                'is_late' => false,
                'late_minutes' => 0,
                'grace_minutes' => $graceMinutes,
                'billable_hours' => 0,
                'rate_per_hour' => $ratePerHour,
                'suggested_fee' => 0.0,
            ];
        }

        $lateMinutes = (int) $rental->expected_return_at->diffInMinutes($now);
        $overGrace = max(0, $lateMinutes - $graceMinutes);
        $billableHours = $overGrace > 0 ? (int) ceil($overGrace / 60) : 0;

        return [
            'is_late' => $overGrace > 0,
            'late_minutes' => $lateMinutes,
            'grace_minutes' => $graceMinutes,
            'billable_hours' => $billableHours,
            'rate_per_hour' => $ratePerHour,
            'suggested_fee' => $billableHours * $ratePerHour,
        ];
    }

    /**
     * Process vehicle return: record post-rental inspection & photos, optional charge, complete booking.
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $inspectionImages
     *
     * @throws ValidationException
     */
    public function completeReturn(Rental $rental, User $staff, array $data, array $inspectionImages = []): Rental
    {
        return DB::transaction(function () use ($rental, $staff, $data, $inspectionImages): Rental {
            /** @var Rental $lockedRental */
            $lockedRental = Rental::query()
                ->whereKey($rental->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::query()
                ->whereKey($lockedRental->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRental->status !== RentalStatus::Ongoing) {
                throw ValidationException::withMessages([
                    'rental' => 'Pengembalian hanya dapat diproses untuk penyewaan berstatus Sedang Disewa.',
                ]);
            }

            $returnAt = now();

            $combinedNotes = $lockedRental->notes;
            if (! empty($data['notes']) && trim((string) $data['notes']) !== '') {
                $returnNote = 'Catatan Pengembalian: '.trim((string) $data['notes']);
                $combinedNotes = $combinedNotes ? $combinedNotes."\n".$returnNote : $returnNote;
            }

            $lockedRental->update([
                'return_staff_id' => $staff->id,
                'actual_return_at' => $returnAt,
                'status' => RentalStatus::Returned,
                'notes' => $combinedNotes,
            ]);

            $inspection = Inspection::query()->create([
                'rental_id' => $lockedRental->id,
                'staff_id' => $staff->id,
                'inspection_type' => InspectionType::PostRental,
                'physical_condition' => trim((string) $data['physical_condition']),
                'fuel_level' => trim((string) $data['fuel_level']),
                'accessories' => isset($data['accessories']) && trim((string) $data['accessories']) !== ''
                    ? trim((string) $data['accessories'])
                    : null,
                'damage_notes' => isset($data['damage_notes']) && trim((string) $data['damage_notes']) !== ''
                    ? trim((string) $data['damage_notes'])
                    : null,
                'inspected_at' => $returnAt,
            ]);

            $this->storeInspectionImages($inspection, $inspectionImages);

            if (! empty($data['charge_type']) && ! empty($data['charge_amount']) && (float) $data['charge_amount'] > 0) {
                $isPaid = (bool) ($data['charge_is_paid'] ?? false);

                AdditionalCharge::query()->create([
                    'rental_id' => $lockedRental->id,
                    'staff_id' => $staff->id,
                    'charge_type' => (string) $data['charge_type'],
                    'description' => isset($data['charge_description']) && trim((string) $data['charge_description']) !== ''
                        ? trim((string) $data['charge_description'])
                        : 'Biaya tambahan saat pengembalian kendaraan.',
                    'amount' => $data['charge_amount'],
                    'is_paid' => $isPaid,
                    'payment_method' => $isPaid ? ($data['charge_payment_method'] ?: 'cash') : null,
                    'paid_at' => $isPaid ? $returnAt : null,
                ]);
            }

            $lockedBooking->update([
                'status' => BookingStatus::Completed,
            ]);

            return $lockedRental->refresh();
        });
    }

    /**
     * Add an additional charge to an ongoing or returned rental.
     *
     * @param  array{charge_type: string, description: string, amount: numeric, is_paid?: mixed, payment_method?: ?string}  $data
     *
     * @throws ValidationException
     */
    public function addAdditionalCharge(Rental $rental, User $staff, array $data): AdditionalCharge
    {
        if ($rental->status === RentalStatus::Scheduled) {
            throw ValidationException::withMessages([
                'charge' => 'Biaya tambahan hanya dapat dicatat setelah kendaraan diserahterimakan.',
            ]);
        }

        $isPaid = (bool) ($data['is_paid'] ?? false);

        return AdditionalCharge::query()->create([
            'rental_id' => $rental->id,
            'staff_id' => $staff->id,
            'charge_type' => (string) $data['charge_type'],
            'description' => trim((string) $data['description']),
            'amount' => $data['amount'],
            'is_paid' => $isPaid,
            'payment_method' => $isPaid ? ($data['payment_method'] ?: 'cash') : null,
            'paid_at' => $isPaid ? now() : null,
        ]);
    }

    public function markChargePaid(Rental $rental, AdditionalCharge $charge, string $paymentMethod = 'cash'): AdditionalCharge
    {
        abort_if($charge->rental_id !== $rental->id, 404);

        if (! $charge->is_paid) {
            $charge->update([
                'is_paid' => true,
                'payment_method' => trim($paymentMethod) !== '' ? trim($paymentMethod) : 'cash',
                'paid_at' => now(),
            ]);
        }

        return $charge->refresh();
    }

    /**
     * @param  list<UploadedFile>  $uploadedImages
     */
    private function storeInspectionImages(Inspection $inspection, array $uploadedImages): void
    {
        foreach ($uploadedImages as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $path = $file->store('inspections/'.$inspection->id, 'public');

            $inspection->images()->create([
                'image_path' => $path,
            ]);
        }
    }
}
