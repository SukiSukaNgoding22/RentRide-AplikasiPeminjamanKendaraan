<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const MAX_UNPAID_BOOKINGS_PER_CUSTOMER = 2;

    public const MAX_RENTAL_DAYS = 30;

    public const MAX_ADVANCE_DAYS = 90;

    public function __construct(
        private readonly VehicleService $vehicleService
    ) {}

    /**
     * Automatically cancel overdue awaiting_payment bookings so schedules are released.
     */
    public function expireOverdueBookings(?int $vehicleId = null): int
    {
        return Booking::query()
            ->where('status', BookingStatus::AwaitingPayment->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->when($vehicleId !== null, fn (Builder $q) => $q->where('vehicle_id', $vehicleId))
            ->update([
                'status' => BookingStatus::Cancelled->value,
                'updated_at' => now(),
            ]);
    }

    /**
     * Create a new booking with database transaction & row-level locking to prevent double booking.
     *
     * @param  array{start_date: string, end_date: string, notes?: ?string}  $data
     *
     * @throws ValidationException
     */
    public function createForCustomer(User $customer, Vehicle $vehicle, array $data): Booking
    {
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->startOfDay();

        if ($end->lte($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai harus lebih besar daripada tanggal mulai.',
            ]);
        }

        if ($start->gt(now()->startOfDay()->addDays(self::MAX_ADVANCE_DAYS))) {
            throw ValidationException::withMessages([
                'start_date' => 'Pemesanan maksimal dilakukan '.self::MAX_ADVANCE_DAYS.' hari sebelum tanggal mulai sewa.',
            ]);
        }

        if ((int) $start->diffInDays($end) > self::MAX_RENTAL_DAYS) {
            throw ValidationException::withMessages([
                'end_date' => 'Durasi sewa maksimal adalah '.self::MAX_RENTAL_DAYS.' hari per pemesanan.',
            ]);
        }

        $expiryMinutes = max(15, (int) Setting::getValue('booking_payment_expiry_minutes', 120));

        return DB::transaction(function () use ($customer, $vehicle, $start, $end, $data, $expiryMinutes): Booking {
            /** @var Vehicle|null $lockedVehicle */
            $lockedVehicle = Vehicle::query()
                ->whereKey($vehicle->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedVehicle || $lockedVehicle->status !== VehicleStatus::Available) {
                throw ValidationException::withMessages([
                    'vehicle' => 'Kendaraan sedang tidak tersedia untuk dipesan.',
                ]);
            }

            // Release any overdue unpaid bookings before enforcing limits & availability
            $this->expireOverdueBookings();

            $activeUnpaidCount = Booking::query()
                ->where('user_id', $customer->id)
                ->where('status', BookingStatus::AwaitingPayment->value)
                ->where(function (Builder $q): void {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->count();

            if ($activeUnpaidCount >= self::MAX_UNPAID_BOOKINGS_PER_CUSTOMER) {
                throw ValidationException::withMessages([
                    'booking' => 'Anda masih memiliki '.self::MAX_UNPAID_BOOKINGS_PER_CUSTOMER.' pemesanan yang menunggu pembayaran. Selesaikan atau batalkan terlebih dahulu sebelum membuat pemesanan baru.',
                ]);
            }

            $startDate = $start->toDateString();
            $endDate = $end->toDateString();

            if (! $this->vehicleService->isAvailableForDates($lockedVehicle, $startDate, $endDate)) {
                throw ValidationException::withMessages([
                    'start_date' => 'Kendaraan sudah memiliki jadwal pemesanan pada periode tanggal tersebut. Silakan pilih tanggal lain.',
                ]);
            }

            $estimate = $this->vehicleService->calculateEstimate($lockedVehicle, $startDate, $endDate);

            return Booking::query()->create([
                'user_id' => $customer->id,
                'vehicle_id' => $lockedVehicle->id,
                'booking_code' => $this->generateBookingCode(),
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_days' => $estimate['total_days'],
                'price_per_day' => $estimate['price_per_day'],
                'total_price' => $estimate['total_price'],
                'status' => BookingStatus::AwaitingPayment,
                'expires_at' => now()->addMinutes($expiryMinutes),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                    ? trim((string) $data['notes'])
                    : null,
            ]);
        });
    }

    /**
     * @param  array{status?: ?string}  $filters
     */
    public function listForCustomer(User $customer, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $this->expireOverdueBookings();

        return $customer->bookings()
            ->with(['vehicle.category', 'vehicle.primaryImage', 'vehicle.images', 'latestPayment', 'rental'])
            ->when(! empty($filters['status']), function (Builder $query) use ($filters): void {
                $query->where('status', (string) $filters['status']);
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array{search?: ?string, status?: ?string}  $filters
     */
    public function listForAdmin(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $this->expireOverdueBookings();

        return Booking::query()
            ->with(['user', 'vehicle.category', 'latestPayment', 'rental'])
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('booking_code', 'like', $term)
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
     * @throws ValidationException
     */
    public function cancelByCustomer(Booking $booking, User $customer): Booking
    {
        abort_if($booking->user_id !== $customer->id, 403);

        return DB::transaction(function () use ($booking): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [BookingStatus::AwaitingPayment, BookingStatus::Pending], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Pemesanan dengan status '.$locked->status->label().' tidak dapat dibatalkan.',
                ]);
            }

            $locked->update(['status' => BookingStatus::Cancelled]);

            return $locked->refresh();
        });
    }

    /**
     * @throws ValidationException
     */
    public function cancelByAdmin(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()
                ->with('rental')
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, [BookingStatus::Completed, BookingStatus::Cancelled], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Pemesanan dengan status '.$locked->status->label().' tidak dapat dibatalkan.',
                ]);
            }

            if ($locked->rental && in_array($locked->rental->status, [RentalStatus::Ongoing, RentalStatus::Returned], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Pemesanan tidak dapat dibatalkan karena kendaraan sudah diserahterimakan.',
                ]);
            }

            $locked->update(['status' => BookingStatus::Cancelled]);

            return $locked->refresh();
        });
    }

    /**
     * Generate a unique booking code in format RR-YYYYMMDD-XXXXXX.
     */
    public function generateBookingCode(): string
    {
        $prefix = 'RR-'.now()->format('Ymd').'-';

        do {
            $code = $prefix.strtoupper(Str::random(6));
        } while (Booking::query()->where('booking_code', $code)->exists());

        return $code;
    }

    /**
     * Retrieve manual bank transfer information from application settings.
     *
     * @return array{bank_name: string, bank_account_number: string, bank_account_holder: string}
     */
    public function getBankTransferInfo(): array
    {
        return [
            'bank_name' => (string) Setting::getValue('bank_name', 'BCA'),
            'bank_account_number' => (string) Setting::getValue('bank_account_number', '-'),
            'bank_account_holder' => (string) Setting::getValue('bank_account_holder', 'RentRide'),
        ];
    }
}
