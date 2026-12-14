@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Profil Customer</h1>
            <p class="mt-1 text-sm text-slate-600">Perbarui informasi pribadi, foto profil, dan kata sandi akun Anda.</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
            <h2 class="text-base font-bold text-slate-900 mb-5">Informasi Pribadi</h2>

            <form method="POST" action="{{ route('customer.profile.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 pb-5 border-b border-slate-100">
                    @if ($user->profile_photo_url)
                        <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="h-16 w-16 rounded-full object-cover border border-slate-200 shrink-0">
                    @else
                        <div class="h-16 w-16 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xl flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex-1 w-full">
                        <label for="profile_photo" class="block text-sm font-medium text-slate-700">Foto Profil <span class="text-slate-400 font-normal">(JPG/PNG/WEBP, maks. 2 MB)</span></label>
                        <input
                            id="profile_photo"
                            name="profile_photo"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-700 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                        >
                        @error('profile_photo') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-slate-700">Nomor Telepon / WhatsApp</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="id_card_number" class="block text-sm font-medium text-slate-700">No. Identitas (KTP/SIM) <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <input id="id_card_number" name="id_card_number" type="text" value="{{ old('id_card_number', $user->id_card_number) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('id_card_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-medium text-slate-700">Alamat</label>
                        <textarea id="address" name="address" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('address', $user->address) }}</textarea>
                        @error('address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                        Simpan Profil
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
            <h2 class="text-base font-bold text-slate-900 mb-5">Ubah Kata Sandi</h2>

            <form method="POST" action="{{ route('customer.profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700">Kata Sandi Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" required class="mt-1 block w-full sm:max-w-md rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                    @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi Baru</label>
                        <input id="password" name="password" type="password" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm" placeholder="Minimal 8 karakter">
                        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi Kata Sandi Baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
