<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Enums\UserRole;
use App\Models\AdditionalCharge;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Global dashboard statistics for Admin overview.
     *
     * @return array<string, int|float>
     */
    public function getAdminDashboardStats(): array
    {
        $verifiedPaymentsTotal = (float) Payment::query()
            ->where('status', PaymentStatus::Verified->value)
            ->sum('amount');

        $paidAdditionalChargesTotal = (float) AdditionalCharge::query()
            ->where('is_paid', true)
            ->sum('amount');

        return [
            'total_vehicles' => Vehicle::query()->count(),
            'total_customers' => User::query()->where('role', UserRole::Customer->value)->count(),
            'total_staff' => User::query()->where('role', UserRole::Staff->value)->count(),
            'total_bookings' => Booking::query()->count(),
            'active_rentals' => Rental::query()->where('status', RentalStatus::Ongoing->value)->count(),
            'pending_payments' => Payment::query()->where('status', PaymentStatus::Pending->value)->count(),
            'total_revenue' => $verifiedPaymentsTotal + $paidAdditionalChargesTotal,
        ];
    }

    /**
     * Summary metrics for a given date range (inclusive).
     *
     * @return array<string, int|float>
     */
    public function getPeriodSummary(Carbon $startDate, Carbon $endDate): array
    {
        $from = $startDate->copy()->startOfDay();
        $to = $endDate->copy()->endOfDay();

        $bookingsBase = Booking::query()->whereBetween('created_at', [$from, $to]);

        $paymentRevenue = (float) Payment::query()
            ->where('status', PaymentStatus::Verified->value)
            ->whereBetween('verified_at', [$from, $to])
            ->sum('amount');

        $chargeRevenue = (float) AdditionalCharge::query()
            ->where('is_paid', true)
            ->whereBetween('paid_at', [$from, $to])
            ->sum('amount');

        return [
            'total_bookings' => (clone $bookingsBase)->count(),
            'confirmed_bookings' => (clone $bookingsBase)->where('status', BookingStatus::Confirmed->value)->count(),
            'completed_bookings' => (clone $bookingsBase)->where('status', BookingStatus::Completed->value)->count(),
            'cancelled_bookings' => (clone $bookingsBase)->where('status', BookingStatus::Cancelled->value)->count(),
            'payment_revenue' => $paymentRevenue,
            'charge_revenue' => $chargeRevenue,
            'total_revenue' => $paymentRevenue + $chargeRevenue,
        ];
    }

    /**
     * Most rented vehicles within an optional date range (excluding cancelled bookings).
     *
     * @return Collection<int, object>
     */
    public function getTopVehicles(?Carbon $startDate = null, ?Carbon $endDate = null, int $limit = 5): Collection
    {
        $query = Booking::query()
            ->select([
                'bookings.vehicle_id',
                'vehicles.name',
                'vehicles.brand',
                'vehicles.plate_number',
                'vehicle_categories.name as category_name',
                DB::raw('COUNT(bookings.id) as rental_count'),
                DB::raw('SUM(bookings.total_days) as total_days'),
                DB::raw('SUM(bookings.total_price) as gross_amount'),
            ])
            ->join('vehicles', 'vehicles.id', '=', 'bookings.vehicle_id')
            ->leftJoin('vehicle_categories', 'vehicle_categories.id', '=', 'vehicles.category_id')
            ->where('bookings.status', '!=', BookingStatus::Cancelled->value);

        if ($startDate && $endDate) {
            $query->whereBetween('bookings.created_at', [
                $startDate->copy()->startOfDay(),
                $endDate->copy()->endOfDay(),
            ]);
        }

        return $query
            ->groupBy([
                'bookings.vehicle_id',
                'vehicles.name',
                'vehicles.brand',
                'vehicles.plate_number',
                'vehicle_categories.name',
            ])
            ->orderByDesc('rental_count')
            ->orderByDesc('gross_amount')
            ->limit($limit)
            ->get();
    }

    public function paginateTransactions(Carbon $startDate, Carbon $endDate, int $perPage = 15): LengthAwarePaginator
    {
        return Booking::query()
            ->with(['user', 'vehicle.category', 'latestPayment', 'rental.additionalCharges'])
            ->whereBetween('created_at', [
                $startDate->copy()->startOfDay(),
                $endDate->copy()->endOfDay(),
            ])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }
}
