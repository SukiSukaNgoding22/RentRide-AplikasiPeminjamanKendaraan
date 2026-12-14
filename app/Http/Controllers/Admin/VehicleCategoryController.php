<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVehicleCategoryRequest;
use App\Http\Requests\Admin\UpdateVehicleCategoryRequest;
use App\Models\VehicleCategory;
use App\Services\VehicleCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VehicleCategoryController extends Controller
{
    public function __construct(
        private readonly VehicleCategoryService $categoryService
    ) {}

    public function index(): View
    {
        $categories = $this->categoryService->paginateForAdmin();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(StoreVehicleCategoryRequest $request): RedirectResponse
    {
        $this->categoryService->create($request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori kendaraan berhasil ditambahkan.');
    }

    public function edit(VehicleCategory $category): View
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(UpdateVehicleCategoryRequest $request, VehicleCategory $category): RedirectResponse
    {
        $this->categoryService->update($category, $request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori kendaraan berhasil diperbarui.');
    }

    public function destroy(VehicleCategory $category): RedirectResponse
    {
        try {
            $this->categoryService->delete($category);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Kategori tidak dapat dihapus.');
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori kendaraan berhasil dihapus.');
    }
}
