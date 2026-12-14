<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class VehicleCategoryService
{
    public function paginateForAdmin(int $perPage = 10): LengthAwarePaginator
    {
        return VehicleCategory::query()
            ->withCount('vehicles')
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * @param  array{name: string, description?: ?string}  $data
     */
    public function create(array $data): VehicleCategory
    {
        return VehicleCategory::query()->create([
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * @param  array{name: string, description?: ?string}  $data
     */
    public function update(VehicleCategory $category, array $data): VehicleCategory
    {
        $category->update([
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
        ]);

        return $category->refresh();
    }

    /**
     * @throws ValidationException
     */
    public function delete(VehicleCategory $category): void
    {
        $hasVehicles = Vehicle::withTrashed()
            ->where('category_id', $category->id)
            ->exists();

        if ($hasVehicles) {
            throw ValidationException::withMessages([
                'category' => 'Kategori tidak dapat dihapus karena masih memiliki data kendaraan.',
            ]);
        }

        $category->delete();
    }
}
