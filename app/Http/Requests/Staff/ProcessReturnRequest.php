<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'physical_condition' => ['required', 'string', 'max:2000'],
            'fuel_level' => ['required', 'string', 'max:50'],
            'accessories' => ['nullable', 'string', 'max:1000'],
            'damage_notes' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'charge_type' => ['nullable', 'string', Rule::in(['late_fee', 'damage_fee', 'fuel_fee', 'other'])],
            'charge_amount' => ['nullable', 'numeric', 'min:1000', 'max:999999999.99', 'required_with:charge_type'],
            'charge_description' => ['nullable', 'string', 'max:1000'],
            'charge_is_paid' => ['nullable', 'boolean'],
            'charge_payment_method' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'physical_condition.required' => 'Kondisi fisik kendaraan setelah pengembalian wajib dicatat.',
            'fuel_level.required' => 'Kondisi bahan bakar setelah pengembalian wajib dicatat.',
            'charge_amount.required_with' => 'Nominal biaya tambahan wajib diisi jika jenis biaya dipilih.',
            'charge_amount.min' => 'Nominal biaya tambahan minimal Rp 1.000.',
            'images.max' => 'Maksimal 6 foto inspeksi yang dapat diunggah.',
            'images.*.image' => 'Setiap file foto inspeksi harus berupa gambar.',
            'images.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran maksimal setiap foto adalah 2 MB.',
        ];
    }
}
