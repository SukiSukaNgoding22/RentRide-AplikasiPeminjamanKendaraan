@extends('layouts.panel')

@section('title', 'Pengaturan Aplikasi')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Pengaturan Aplikasi</h1>
            <p class="mt-1 text-sm text-slate-600">Atur identitas perusahaan, rekening transfer bank manual, batas waktu pembayaran, dan kebijakan keterlambatan.</p>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                <h2 class="text-base font-bold text-slate-900">Identitas Perusahaan</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="company_name" class="block text-sm font-medium text-slate-700">Nama Perusahaan / Rental</label>
                        <input id="company_name" name="company_name" type="text" value="{{ old('company_name', $settings['company_name']) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('company_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="company_phone" class="block text-sm font-medium text-slate-700">Telepon Perusahaan</label>
                        <input id="company_phone" name="company_phone" type="text" value="{{ old('company_phone', $settings['company_phone']) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('company_phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="company_address" class="block text-sm font-medium text-slate-700">Alamat Garasi / Kantor</label>
                        <textarea id="company_address" name="company_address" rows="2" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('company_address', $settings['company_address']) }}</textarea>
                        @error('company_address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                <h2 class="text-base font-bold text-slate-900">Rekening Transfer Bank</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="bank_name" class="block text-sm font-medium text-slate-700">Nama Bank</label>
                        <input id="bank_name" name="bank_name" type="text" value="{{ old('bank_name', $settings['bank_name']) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('bank_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="bank_account_number" class="block text-sm font-medium text-slate-700">Nomor Rekening</label>
                        <input id="bank_account_number" name="bank_account_number" type="text" value="{{ old('bank_account_number', $settings['bank_account_number']) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
                        @error('bank_account_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="bank_account_holder" class="block text-sm font-medium text-slate-700">Atas Nama</label>
                        <input id="bank_account_holder" name="bank_account_holder" type="text" value="{{ old('bank_account_holder', $settings['bank_account_holder']) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('bank_account_holder') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                <h2 class="text-base font-bold text-slate-900">Kebijakan Pemesanan &amp; Keterlambatan</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="booking_payment_expiry_minutes" class="block text-sm font-medium text-slate-700">Batas Waktu Bayar (Menit)</label>
                        <input id="booking_payment_expiry_minutes" name="booking_payment_expiry_minutes" type="number" min="15" max="10080" value="{{ old('booking_payment_expiry_minutes', $settings['booking_payment_expiry_minutes']) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('booking_payment_expiry_minutes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="late_return_grace_minutes" class="block text-sm font-medium text-slate-700">Toleransi Terlambat (Menit)</label>
                        <input id="late_return_grace_minutes" name="late_return_grace_minutes" type="number" min="0" max="1440" value="{{ old('late_return_grace_minutes', $settings['late_return_grace_minutes']) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('late_return_grace_minutes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="late_fee_per_hour" class="block text-sm font-medium text-slate-700">Denda Keterlambatan / Jam (Rp)</label>
                        <input id="late_fee_per_hour" name="late_fee_per_hour" type="number" min="0" step="1000" value="{{ old('late_fee_per_hour', $settings['late_fee_per_hour']) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('late_fee_per_hour') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
@endsection
