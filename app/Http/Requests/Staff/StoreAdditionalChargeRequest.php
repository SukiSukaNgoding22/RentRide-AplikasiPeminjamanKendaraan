<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdditionalChargeRequest extends FormRequest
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
            'charge_type' => ['required', 'string', Rule::in(['late_fee', 'damage_fee', 'fuel_fee', 'other'])],
            'description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:1000', 'max:999999999.99'],
            'is_paid' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'charge_type.required' => 'Jenis biaya tambahan wajib dipilih.',
            'description.required' => 'Keterangan biaya tambahan wajib diisi.',
            'amount.required' => 'Nominal biaya tambahan wajib diisi.',
            'amount.min' => 'Nominal biaya tambahan minimal Rp 1.000.',
        ];
    }
}
