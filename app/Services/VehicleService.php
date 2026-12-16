<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleImage;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VehicleService
{
    /**
     * @param  array{search?: ?string, category_id?: mixed, status?: ?string}  $filters
     */
    public function listForAdmin(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return Vehicle::query()
            ->with(['category', 'primaryImage', 'images'])
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('brand', 'like', $term)
                        ->orWhere('type', 'like', $term)
                        ->orWhere('plate_number', 'like', $term);
                });
            })
            ->when(! empty($filters['category_id']), function (Builder $query) use ($filters): void {
                $query->where('category_id', (int) $filters['category_id']);
            })
            ->when(! empty($filters['status']), function (Builder $query) use ($filters): void {
                $query->where('status', (string) $filters['status']);
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array{
     *     search?: ?string,
     *     category_id?: mixed,
     *     transmission?: ?string,
     *     min_passengers?: mixed,
     *     sort?: ?string,
     *     start_date?: ?string,
     *     end_date?: ?string
     * }  $filters
     */
    public function listForCatalog(array $filters = [], int $perPage = 9): LengthAwarePaginator
    {
        $query = Vehicle::query()
            ->with(['category', 'primaryImage', 'images'])
            ->where('status', VehicleStatus::Available->value)
            ->when(! empty($filters['category_id']), function (Builder $query) use ($filters): void {
                $query->where('category_id', (int) $filters['category_id']);
            })
            ->when(! empty($filters['transmission']), function (Builder $query) use ($filters): void {
                $query->where('transmission', (string) $filters['transmission']);
            })
            ->when(! empty($filters['min_passengers']), function (Builder $query) use ($filters): void {
                $query->where('passenger_capacity', '>=', (int) $filters['min_passengers']);
            })
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('brand', 'like', $term)
                        ->orWhere('type', 'like', $term);
                });
            });

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $startDate = Carbon::parse((string) $filters['start_date'])->toDateString();
            $endDate = Carbon::parse((string) $filters['end_date'])->toDateString();

            if ($endDate > $startDate) {
                $this->applyAvailabilityFilter($query, $startDate, $endDate);
            }
        }

        match ($filters['sort'] ?? 'latest') {
            'price_asc' => $query->orderBy('price_per_day', 'asc'),
            'price_desc' => $query->orderBy('price_per_day', 'desc'),
            default => $query->latest(),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Check whether a vehicle is available for the requested rental period.
     */
    public function isAvailableForDates(Vehicle $vehicle, string $startDate, string $endDate): bool
    {
        if ($vehicle->status !== VehicleStatus::Available || $vehicle->trashed()) {
            return false;
        }

        $start = Carbon::parse($startDate)->toDateString();
        $end = Carbon::parse($endDate)->toDateString();

        if ($end <= $start) {
            return false;
        }

        return ! $vehicle->bookings()
            ->where(function (Builder $query): void {
                $this->scopeBlockingBookings($query);
            })
            ->where(function (Builder $query) use ($start, $end): void {
                $this->scopeOverlappingPeriod($query, $start, $end);
            })
            ->exists();
    }

    /**
     * Calculate rental duration (days) and estimated cost based on PRD business rules.
     *
     * @return array{total_days: int, price_per_day: float, total_price: float}
     */
    public function calculateEstimate(Vehicle $vehicle, string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        $totalDays = max(1, (int) $start->diffInDays($end));
        $pricePerDay = (float) $vehicle->price_per_day;

        return [
            'total_days' => $totalDays,
            'price_per_day' => $pricePerDay,
            'total_price' => $totalDays * $pricePerDay,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $uploadedImages
     */
    public function create(array $data, array $uploadedImages = []): Vehicle
    {
        return DB::transaction(function () use ($data, $uploadedImages): Vehicle {
            $vehicle = Vehicle::query()->create([
                'category_id' => (int) $data['category_id'],
                'name' => trim((string) $data['name']),
                'brand' => trim((string) $data['brand']),
                'type' => trim((string) $data['type']),
                'production_year' => (int) $data['production_year'],
                'plate_number' => strtoupper(trim((string) $data['plate_number'])),
                'passenger_capacity' => (int) $data['passenger_capacity'],
                'transmission' => (string) $data['transmission'],
                'fuel_type' => (string) $data['fuel_type'],
                'price_per_day' => $data['price_per_day'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? VehicleStatus::Available->value,
            ]);

            $this->storeImages($vehicle, $uploadedImages);

            return $vehicle->load(['category', 'images', 'primaryImage']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $uploadedImages
     */
    public function update(Vehicle $vehicle, array $data, array $uploadedImages = []): Vehicle
    {
        return DB::transaction(function () use ($vehicle, $data, $uploadedImages): Vehicle {
            $vehicle->update([
                'category_id' => (int) $data['category_id'],
                'name' => trim((string) $data['name']),
                'brand' => trim((string) $data['brand']),
                'type' => trim((string) $data['type']),
                'production_year' => (int) $data['production_year'],
                'plate_number' => strtoupper(trim((string) $data['plate_number'])),
                'passenger_capacity' => (int) $data['passenger_capacity'],
                'transmission' => (string) $data['transmission'],
                'fuel_type' => (string) $data['fuel_type'],
                'price_per_day' => $data['price_per_day'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'],
            ]);

            $this->storeImages($vehicle, $uploadedImages);

            return $vehicle->refresh()->load(['category', 'images', 'primaryImage']);
        });
    }

    public function setPrimaryImage(Vehicle $vehicle, VehicleImage $image): void
    {
        abort_if($image->vehicle_id !== $vehicle->id, 404);

        DB::transaction(function () use ($vehicle, $image): void {
            $vehicle->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    public function deleteImage(Vehicle $vehicle, VehicleImage $image): void
    {
        abort_if($image->vehicle_id !== $vehicle->id, 404);

        DB::transaction(function () use ($vehicle, $image): void {
            $wasPrimary = $image->is_primary;
            $path = $image->image_path;

            $image->delete();

            if ($path !== '' && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }

            if ($wasPrimary) {
                $nextImage = $vehicle->images()->oldest()->first();
                if ($nextImage) {
                    $nextImage->update(['is_primary' => true]);
                }
            }
        });
    }

    public function delete(Vehicle $vehicle): void
    {
        $vehicle->delete();
    }

    /**
     * @param  list<UploadedFile>  $uploadedImages
     */
    private function storeImages(Vehicle $vehicle, array $uploadedImages): void
    {
        if ($uploadedImages === []) {
            return;
        }

        $hasPrimary = $vehicle->images()->where('is_primary', true)->exists();

        foreach ($uploadedImages as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $path = $file->store('vehicles/'.$vehicle->id, 'public');

            $vehicle->images()->create([
                'image_path' => $path,
                'is_primary' => ! $hasPrimary,
            ]);

            $hasPrimary = true;
        }
    }

    private function applyAvailabilityFilter(Builder $query, string $startDate, string $endDate): void
    {
        $query->whereDoesntHave('bookings', function (Builder $bookingQuery) use ($startDate, $endDate): void {
            $this->scopeBlockingBookings($bookingQuery);
            $this->scopeOverlappingPeriod($bookingQuery, $startDate, $endDate);
        });
    }

    private function scopeOverlappingPeriod(Builder $bookingQuery, string $startDate, string $endDate): void
    {
        $today = now()->toDateString();

        $bookingQuery->where(function (Builder $periodQuery) use ($startDate, $endDate, $today): void {
            $periodQuery->where(function (Builder $overlap) use ($startDate, $endDate): void {
                $overlap->whereDate('start_date', '<', $endDate)
                    ->whereDate('end_date', '>', $startDate);
            });

            if ($startDate <= $today) {
                $periodQuery->orWhere(function (Builder $overdueOngoing) use ($today): void {
                    $overdueOngoing->whereDate('end_date', '<=', $today)
                        ->whereHas('rental', function (Builder $rental): void {
                            $rental->where('status', RentalStatus::Ongoing->value);
                        });
                });
            }
        });
    }

    private function scopeBlockingBookings(Builder $query): void
    {
        $query->where(function (Builder $statusQuery): void {
            $statusQuery->whereIn('status', [
                BookingStatus::Pending->value,
                BookingStatus::Confirmed->value,
            ])->orWhere(function (Builder $awaitingQuery): void {
                $awaitingQuery->where('status', BookingStatus::AwaitingPayment->value)
                    ->where(function (Builder $expiryQuery): void {
                        $expiryQuery->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                    });
            });
        })->where(function (Builder $rentalQuery): void {
            $rentalQuery->whereDoesntHave('rental')
                ->orWhereHas('rental', function (Builder $activeRental): void {
                    $activeRental->whereIn('status', [
                        RentalStatus::Scheduled->value,
                        RentalStatus::Ongoing->value,
                    ]);
                });
        });
    }
}
