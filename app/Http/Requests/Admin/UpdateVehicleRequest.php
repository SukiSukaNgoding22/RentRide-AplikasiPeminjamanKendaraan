<?php

namespace App\Http\Requests\Admin;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('plate_number')) {
            $this->merge([
                'plate_number' => strtoupper(trim((string) $this->input('plate_number'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Vehicle|null $vehicle */
        $vehicle = $this->route('vehicle');
        $maxYear = (int) date('Y') + 1;

        return [
            'category_id' => ['required', 'integer', 'exists:vehicle_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', 'max:100'],
            'production_year' => ['required', 'integer', 'min:1990', 'max:'.$maxYear],
            'plate_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('vehicles', 'plate_number')->ignore($vehicle?->id),
            ],
            'passenger_capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'transmission' => ['required', 'string', Rule::in(['manual', 'automatic'])],
            'fuel_type' => ['required', 'string', Rule::in(['bensin', 'diesel', 'listrik', 'hybrid'])],
            'price_per_day' => ['required', 'numeric', 'min:1000', 'max:999999999.99'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', Rule::in(VehicleStatus::values())],
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori kendaraan wajib dipilih.',
            'plate_number.unique' => 'Nomor plat sudah digunakan kendaraan lain.',
            'price_per_day.min' => 'Harga sewa per hari minimal Rp 1.000.',
            'images.max' => 'Maksimal 6 foto yang dapat diunggah sekaligus.',
            'images.*.image' => 'Setiap file yang diunggah harus berupa gambar.',
            'images.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran maksimal setiap foto adalah 2 MB.',
        ];
    }
}
