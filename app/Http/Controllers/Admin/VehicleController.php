<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVehicleRequest;
use App\Http\Requests\Admin\UpdateVehicleRequest;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\VehicleImage;
use App\Services\VehicleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function __construct(
        private readonly VehicleService $vehicleService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'category_id', 'status']);
        $vehicles = $this->vehicleService->listForAdmin($filters);
        $categories = VehicleCategory::query()->orderBy('name')->get();
        $statuses = VehicleStatus::cases();

        return view('admin.vehicles.index', compact('vehicles', 'categories', 'statuses', 'filters'));
    }

    public function create(): View
    {
        $categories = VehicleCategory::query()->orderBy('name')->get();
        $statuses = VehicleStatus::cases();

        return view('admin.vehicles.create', compact('categories', 'statuses'));
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        $vehicle = $this->vehicleService->create(
            $request->validated(),
            $request->file('images', [])
        );

        return redirect()
            ->route('admin.vehicles.edit', $vehicle)
            ->with('success', 'Kendaraan '.$vehicle->name.' berhasil ditambahkan.');
    }

    public function edit(Vehicle $vehicle): View
    {
        $vehicle->load(['category', 'images']);
        $categories = VehicleCategory::query()->orderBy('name')->get();
        $statuses = VehicleStatus::cases();

        return view('admin.vehicles.edit', compact('vehicle', 'categories', 'statuses'));
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $this->vehicleService->update(
            $vehicle,
            $request->validated(),
            $request->file('images', [])
        );

        return redirect()
            ->route('admin.vehicles.edit', $vehicle)
            ->with('success', 'Data kendaraan berhasil diperbarui.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $name = $vehicle->name;
        $this->vehicleService->delete($vehicle);

        return redirect()
            ->route('admin.vehicles.index')
            ->with('success', 'Kendaraan '.$name.' berhasil dihapus (nonaktif).');
    }

    public function setPrimaryImage(Vehicle $vehicle, VehicleImage $image): RedirectResponse
    {
        $this->vehicleService->setPrimaryImage($vehicle, $image);

        return redirect()
            ->route('admin.vehicles.edit', $vehicle)
            ->with('success', 'Foto utama kendaraan berhasil diperbarui.');
    }

    public function destroyImage(Vehicle $vehicle, VehicleImage $image): RedirectResponse
    {
        $this->vehicleService->deleteImage($vehicle, $image);

        return redirect()
            ->route('admin.vehicles.edit', $vehicle)
            ->with('success', 'Foto kendaraan berhasil dihapus.');
    }
}
