<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\BookingService;
use App\Services\VehicleService;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VehicleCatalogController extends Controller
{
    public function __construct(
        private readonly VehicleService $vehicleService
    ) {}

    public function index(Request $request): View
    {
        $maxAdvanceDate = now()->startOfDay()->addDays(BookingService::MAX_ADVANCE_DAYS)->toDateString();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'transmission' => ['nullable', Rule::in(['automatic', 'manual'])],
            'min_passengers' => ['nullable', 'integer', 'min:1', 'max:20'],
            'sort' => ['nullable', Rule::in(['latest', 'price_asc', 'price_desc'])],
            'start_date' => ['nullable', 'required_with:end_date', 'date', 'after_or_equal:today', 'before_or_equal:'.$maxAdvanceDate],
            'end_date' => [
                'nullable',
                'required_with:start_date',
                'date',
                'after:start_date',
                function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                    if (! $value || ! $request->filled('start_date')) {
                        return;
                    }

                    try {
                        $start = Carbon::parse((string) $request->input('start_date'))->startOfDay();
                        $end = Carbon::parse((string) $value)->startOfDay();
                    } catch (\Throwable) {
                        return;
                    }

                    if ((int) $start->diffInDays($end) > BookingService::MAX_RENTAL_DAYS) {
                        $fail('Durasi sewa maksimal adalah '.BookingService::MAX_RENTAL_DAYS.' hari per pemesanan.');
                    }
                },
            ],
        ], [
            'start_date.required_with' => 'Tanggal mulai wajib diisi jika tanggal selesai dipilih.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'start_date.before_or_equal' => 'Tanggal mulai maksimal '.BookingService::MAX_ADVANCE_DAYS.' hari dari hari ini.',
            'end_date.required_with' => 'Tanggal selesai wajib diisi jika tanggal mulai dipilih.',
            'end_date.after' => 'Tanggal selesai harus lebih besar daripada tanggal mulai.',
        ]);

        $filters = [
            'search' => isset($validated['search']) ? trim((string) $validated['search']) : '',
            'category_id' => isset($validated['category_id']) ? (int) $validated['category_id'] : null,
            'transmission' => $validated['transmission'] ?? '',
            'min_passengers' => isset($validated['min_passengers']) ? (int) $validated['min_passengers'] : null,
            'sort' => $validated['sort'] ?? 'latest',
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
        ];

        $rentalDays = null;
        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $start = Carbon::parse((string) $filters['start_date'])->startOfDay();
            $end = Carbon::parse((string) $filters['end_date'])->startOfDay();
            $rentalDays = max(1, (int) $start->diffInDays($end));
        }

        $vehicles = $this->vehicleService->listForCatalog($filters);
        $categories = VehicleCategory::query()
            ->withCount([
                'vehicles as available_vehicles_count' => fn ($query) => $query->where('status', VehicleStatus::Available->value),
            ])
            ->orderBy('name')
            ->get();

        $totalAvailableCount = (int) $categories->sum('available_vehicles_count');

        return view('vehicles.index', compact(
            'vehicles',
            'categories',
            'filters',
            'rentalDays',
            'totalAvailableCount'
        ));
    }

    public function show(Request $request, Vehicle $vehicle): View
    {
        abort_if($vehicle->status === VehicleStatus::Inactive, 404);

        $vehicle->load(['category', 'images', 'primaryImage']);

        $availability = null;
        $estimate = null;

        if ($request->filled('start_date') || $request->filled('end_date')) {
            $dates = $request->validate([
                'start_date' => ['required', 'date', 'after_or_equal:today'],
                'end_date' => ['required', 'date', 'after:start_date'],
            ], [
                'start_date.required' => 'Tanggal mulai wajib diisi.',
                'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
                'end_date.required' => 'Tanggal selesai wajib diisi.',
                'end_date.after' => 'Tanggal selesai harus lebih besar daripada tanggal mulai.',
            ]);

            $availability = $this->vehicleService->isAvailableForDates(
                $vehicle,
                $dates['start_date'],
                $dates['end_date']
            );

            $estimate = $this->vehicleService->calculateEstimate(
                $vehicle,
                $dates['start_date'],
                $dates['end_date']
            );
        }

        return view('vehicles.show', compact('vehicle', 'availability', 'estimate'));
    }
}
