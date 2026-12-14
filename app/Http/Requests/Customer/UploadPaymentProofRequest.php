<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UploadPaymentProofRequest extends FormRequest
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
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proof.required' => 'File bukti pembayaran wajib dipilih.',
            'proof.file' => 'Bukti pembayaran harus berupa file yang valid.',
            'proof.mimes' => 'Format file bukti pembayaran harus JPG, JPEG, PNG, WEBP, atau PDF.',
            'proof.max' => 'Ukuran maksimal file bukti pembayaran adalah 4 MB.',
        ];
    }
}
