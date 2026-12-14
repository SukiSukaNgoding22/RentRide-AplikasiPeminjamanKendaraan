@extends('layouts.panel')

@section('title', 'Kelola Kendaraan')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Kelola Kendaraan</h1>
                <p class="mt-1 text-sm text-slate-600">Tambah, perbarui, atur foto, dan kelola status armada mobil &amp; motor.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                    Kelola Kategori
                </a>
                <a href="{{ route('admin.vehicles.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                    + Tambah Kendaraan
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.vehicles.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari nama, merek, plat..."
                    class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                >
                <select name="category_id" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('admin.vehicles.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            @if ($vehicles->isEmpty())
                <div class="px-6 py-12 text-center text-sm text-slate-500">
                    Belum ada data kendaraan yang sesuai filter.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3">Kendaraan</th>
                                <th class="px-6 py-3">Kategori</th>
                                <th class="px-6 py-3">No. Plat</th>
                                <th class="px-6 py-3">Harga / Hari</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($vehicles as $vehicle)
                                @php
                                    $badgeClass = match ($vehicle->status) {
                                        \App\Enums\VehicleStatus::Available => 'bg-emerald-50 text-emerald-700',
                                        \App\Enums\VehicleStatus::Maintenance => 'bg-amber-50 text-amber-700',
                                        \App\Enums\VehicleStatus::Inactive => 'bg-slate-100 text-slate-600',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            @if ($vehicle->thumbnail_url)
                                                <img src="{{ $vehicle->thumbnail_url }}" alt="{{ $vehicle->name }}" class="h-12 w-16 rounded-lg object-cover border border-slate-200 shrink-0">
                                            @else
                                                <div class="h-12 w-16 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-xs text-slate-400 shrink-0">
                                                    No foto
                                                </div>
                                            @endif
                                            <div>
                                                <p class="font-semibold text-slate-900">{{ $vehicle->name }}</p>
                                                <p class="text-xs text-slate-500">
                                                    {{ $vehicle->brand }} &middot; {{ $vehicle->type }} &middot; {{ $vehicle->production_year }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">{{ $vehicle->category?->name ?? '-' }}</td>
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-800">{{ $vehicle->plate_number }}</td>
                                    <td class="px-6 py-4 font-semibold text-slate-900">
                                        Rp {{ number_format((float) $vehicle->price_per_day, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                            {{ $vehicle->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.vehicles.destroy', $vehicle) }}" onsubmit="return confirm('Yakin ingin menghapus kendaraan ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                                    Hapus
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
            {{ $vehicles->links() }}
        </div>
    </div>
@endsection
