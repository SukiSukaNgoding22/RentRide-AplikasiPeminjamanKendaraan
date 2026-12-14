@extends('layouts.panel')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-6">
            <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Kembali ke daftar pengguna</a>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">Tambah Akun Petugas / Customer</h1>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-medium text-slate-700">Role</label>
                        <select id="role" name="role" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected(old('role', \App\Enums\UserRole::Staff->value) === $role->value)>
                                    {{ $role->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-slate-700">Nomor Telepon</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="id_card_number" class="block text-sm font-medium text-slate-700">No. Identitas (KTP/SIM) <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <input id="id_card_number" name="id_card_number" type="text" value="{{ old('id_card_number') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-medium text-slate-700">Alamat <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <textarea id="address" name="address" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('address') }}</textarea>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi</label>
                        <input id="password" name="password" type="password" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm" placeholder="Minimal 8 karakter">
                        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi Kata Sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                    <span>Akun aktif</span>
                </label>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-200">
                    <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">Batal</a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition cursor-pointer">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
@endsection
