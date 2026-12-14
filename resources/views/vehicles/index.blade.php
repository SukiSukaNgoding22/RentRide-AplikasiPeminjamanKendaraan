@extends('layouts.app')

@section('title', 'Katalog Kendaraan')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-slate-900">Katalog Mobil &amp; Motor</h1>
            <p class="mt-2 text-sm text-slate-600">
                Temukan kendaraan yang siap disewa. Gunakan filter kategori, pencarian, urutan harga, atau tanggal penyewaan.
            </p>
        </div>

        <form method="GET" action="{{ route('vehicles.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs mb-8 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="search" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Cari Nama / Merek</label>
                    <input
                        id="search"
                        type="text"
                        name="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Avanza, Vario, Honda..."
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                </div>

                <div>
                    <label for="category_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Kategori</label>
                    <select id="category_id" name="category_id" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="transmission" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Transmisi</label>
                    <select id="transmission" name="transmission" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                        <option value="">Semua Transmisi</option>
                        <option value="automatic" @selected(($filters['transmission'] ?? '') === 'automatic')>Automatic</option>
                        <option value="manual" @selected(($filters['transmission'] ?? '') === 'manual')>Manual</option>
                    </select>
                </div>

                <div>
                    <label for="sort" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Urutkan Harga</label>
                    <select id="sort" name="sort" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                        <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Terbaru</option>
                        <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Harga Terendah</option>
                        <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Harga Tertinggi</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-100 items-end">
                <div>
                    <label for="start_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal Mulai (Opsional)</label>
                    <input
                        id="start_date"
                        type="date"
                        name="start_date"
                        min="{{ date('Y-m-d') }}"
                        value="{{ old('start_date', $filters['start_date'] ?? '') }}"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    >
                    @error('start_date')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="end_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal Selesai (Opsional)</label>
                    <input
                        id="end_date"
                        type="date"
                        name="end_date"
                        min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                        value="{{ old('end_date', $filters['end_date'] ?? '') }}"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    >
                    @error('end_date')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                        Terapkan Filter
                    </button>
                    <a href="{{ route('vehicles.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        @if ($vehicles->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-12 text-center shadow-xs">
                <p class="text-base font-semibold text-slate-900">Tidak ada kendaraan tersedia</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah kata kunci pencarian, kategori, atau rentang tanggal sewa Anda.</p>
                <a href="{{ route('vehicles.index') }}" class="mt-4 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 transition">
                    Lihat Semua Kendaraan
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($vehicles as $vehicle)
                    @php
                        $detailParams = array_filter([
                            'start_date' => $filters['start_date'] ?? null,
                            'end_date' => $filters['end_date'] ?? null,
                        ]);
                    @endphp
                    <article class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-xs hover:shadow-md transition flex flex-col">
                        <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
                            @if ($vehicle->thumbnail_url)
                                <img src="{{ $vehicle->thumbnail_url }}" alt="{{ $vehicle->name }}" class="h-full w-full object-cover">
                            @else
                                <div class="h-full w-full flex flex-col items-center justify-center text-slate-400 bg-gradient-to-br from-slate-100 to-slate-200">
                                    <span class="text-sm font-semibold">{{ $vehicle->brand }}</span>
                                    <span class="text-xs mt-0.5">{{ $vehicle->category?->name ?? 'Kendaraan' }}</span>
                                </div>
                            @endif
                            <span class="absolute top-3 left-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-slate-800 shadow-xs">
                                {{ $vehicle->category?->name ?? '-' }}
                            </span>
                        </div>

                        <div class="p-5 flex-1 flex flex-col">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h2 class="text-lg font-bold text-slate-900">{{ $vehicle->name }}</h2>
                                    <p class="text-xs text-slate-500">{{ $vehicle->brand }} &middot; {{ $vehicle->type }} &middot; {{ $vehicle->production_year }}</p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-600">
                                <span class="rounded-md bg-slate-100 px-2.5 py-1 capitalize">{{ $vehicle->transmission }}</span>
                                <span class="rounded-md bg-slate-100 px-2.5 py-1 capitalize">{{ $vehicle->fuel_type }}</span>
                                <span class="rounded-md bg-slate-100 px-2.5 py-1">{{ $vehicle->passenger_capacity }} Penumpang</span>
                            </div>

                            <div class="mt-auto pt-5 flex items-center justify-between gap-3 border-t border-slate-100 mt-5">
                                <div>
                                    <p class="text-xs text-slate-500">Mulai dari</p>
                                    <p class="text-lg font-extrabold text-indigo-600">
                                        Rp {{ number_format((float) $vehicle->price_per_day, 0, ',', '.') }}
                                        <span class="text-xs font-normal text-slate-500">/ hari</span>
                                    </p>
                                </div>
                                <a href="{{ route('vehicles.show', array_merge(['vehicle' => $vehicle], $detailParams)) }}" class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-600 transition">
                                    Detail
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $vehicles->links() }}
            </div>
        @endif
    </div>
@endsection
