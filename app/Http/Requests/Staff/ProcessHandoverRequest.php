<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;

class ProcessHandoverRequest extends FormRequest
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
            'identity_verified' => ['accepted'],
            'id_card_number' => ['nullable', 'string', 'max:50'],
            'physical_condition' => ['required', 'string', 'max:2000'],
            'fuel_level' => ['required', 'string', 'max:50'],
            'accessories' => ['nullable', 'string', 'max:1000'],
            'damage_notes' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:1000'],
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
            'identity_verified.accepted' => 'Verifikasi identitas penyewa wajib dikonfirmasi sebelum serah terima.',
            'physical_condition.required' => 'Kondisi fisik kendaraan wajib dicatat.',
            'fuel_level.required' => 'Kondisi bahan bakar wajib dicatat.',
            'images.max' => 'Maksimal 6 foto inspeksi yang dapat diunggah.',
            'images.*.image' => 'Setiap file foto inspeksi harus berupa gambar.',
            'images.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran maksimal setiap foto adalah 2 MB.',
        ];
    }
}
