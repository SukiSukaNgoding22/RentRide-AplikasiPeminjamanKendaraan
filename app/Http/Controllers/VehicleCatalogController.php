<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\VehicleService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleCatalogController extends Controller
{
    public function __construct(
        private readonly VehicleService $vehicleService
    ) {}

    public function index(Request $request): View
    {
        $validatedDates = $request->validate([
            'start_date' => ['nullable', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
        ], [
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'end_date.after' => 'Tanggal selesai harus lebih besar daripada tanggal mulai.',
        ]);

        $filters = array_merge(
            $request->only(['search', 'category_id', 'transmission', 'sort']),
            $validatedDates
        );

        $vehicles = $this->vehicleService->listForCatalog($filters);
        $categories = VehicleCategory::query()->orderBy('name')->get();

        return view('vehicles.index', compact('vehicles', 'categories', 'filters'));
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
