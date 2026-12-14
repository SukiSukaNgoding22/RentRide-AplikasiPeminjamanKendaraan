<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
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
            'company_name' => ['required', 'string', 'max:150'],
            'company_phone' => ['required', 'string', 'max:30'],
            'company_address' => ['required', 'string', 'max:500'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:100'],
            'bank_account_holder' => ['required', 'string', 'max:150'],
            'booking_payment_expiry_minutes' => ['required', 'integer', 'min:15', 'max:10080'],
            'late_return_grace_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'late_fee_per_hour' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ];
    }
}
