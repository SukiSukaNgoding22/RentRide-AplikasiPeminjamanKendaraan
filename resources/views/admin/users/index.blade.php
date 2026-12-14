@extends('layouts.panel')

@section('title', 'Manajemen Customer & Petugas')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Manajemen Pengguna</h1>
                <p class="mt-1 text-sm text-slate-600">Kelola akun Customer dan Petugas (Staff) beserta status aktifnya.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                + Tambah Pengguna
            </a>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari nama, email, telepon..."
                    class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                >
                <select name="role" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    <option value="">Semua Role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </select>
                <select name="is_active" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    <option value="">Semua Status</option>
                    <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Aktif</option>
                    <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Nonaktif</option>
                </select>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            @if ($users->isEmpty())
                <div class="px-6 py-12 text-center text-sm text-slate-500">
                    Tidak ada data pengguna yang sesuai filter.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3">Pengguna</th>
                                <th class="px-6 py-3">Role</th>
                                <th class="px-6 py-3">Telepon</th>
                                <th class="px-6 py-3">Booking</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($users as $managedUser)
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-slate-900">{{ $managedUser->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $managedUser->email }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $managedUser->isStaff() ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $managedUser->role->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">{{ $managedUser->phone ?: '-' }}</td>
                                    <td class="px-6 py-4 text-slate-600">{{ $managedUser->bookings_count }}</td>
                                    <td class="px-6 py-4">
                                        @if ($managedUser->is_active)
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Aktif</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('admin.users.edit', $managedUser) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.users.toggle-status', $managedUser) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg border px-3 py-1.5 text-xs font-medium transition cursor-pointer {{ $managedUser->is_active ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                                    {{ $managedUser->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="mt-6">
            {{ $users->links() }}
        </div>
    </div>
@endsection
