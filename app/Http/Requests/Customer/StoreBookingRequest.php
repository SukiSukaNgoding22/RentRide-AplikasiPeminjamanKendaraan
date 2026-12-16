<?php

namespace App\Http\Requests\Customer;

use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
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
        $maxStartDate = now()->addDays(BookingService::MAX_ADVANCE_DAYS)->toDateString();

        return [
            'start_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.$maxStartDate],
            'end_date' => ['required', 'date', 'after:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $start = Carbon::parse((string) $this->input('start_date'))->startOfDay();
                $end = Carbon::parse((string) $this->input('end_date'))->startOfDay();

                if ((int) $start->diffInDays($end) > BookingService::MAX_RENTAL_DAYS) {
                    $validator->errors()->add(
                        'end_date',
                        'Durasi sewa maksimal adalah '.BookingService::MAX_RENTAL_DAYS.' hari per pemesanan.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.required' => 'Tanggal mulai sewa wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai sewa tidak boleh sebelum hari ini.',
            'start_date.before_or_equal' => 'Pemesanan maksimal dilakukan '.BookingService::MAX_ADVANCE_DAYS.' hari ke depan.',
            'end_date.required' => 'Tanggal selesai sewa wajib diisi.',
            'end_date.after' => 'Tanggal selesai sewa harus lebih besar daripada tanggal mulai.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }
}
