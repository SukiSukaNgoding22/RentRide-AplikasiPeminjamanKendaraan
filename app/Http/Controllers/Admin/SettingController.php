<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $settings = [
            'company_name' => Setting::getValue('company_name', 'RentRide'),
            'company_phone' => Setting::getValue('company_phone', ''),
            'company_address' => Setting::getValue('company_address', ''),
            'bank_name' => Setting::getValue('bank_name', 'BCA'),
            'bank_account_number' => Setting::getValue('bank_account_number', ''),
            'bank_account_holder' => Setting::getValue('bank_account_holder', ''),
            'booking_payment_expiry_minutes' => Setting::getValue('booking_payment_expiry_minutes', '120'),
            'late_return_grace_minutes' => Setting::getValue('late_return_grace_minutes', '60'),
            'late_fee_per_hour' => Setting::getValue('late_fee_per_hour', '25000'),
        ];

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $key => $value) {
            Setting::setValue($key, $value);
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Pengaturan aplikasi berhasil disimpan.');
    }
}
