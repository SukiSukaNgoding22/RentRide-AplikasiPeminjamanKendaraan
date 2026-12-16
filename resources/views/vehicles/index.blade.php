@extends('layouts.app')

@section('title', 'Katalog Kendaraan')

@section('content')
    @php
        $carStockUrl = 'https://images.unsplash.com/photo-1758411898280-2dc7c95e0ba7?auto=format&fit=crop&w=1200&q=80';
        $motorStockUrl = 'https://images.unsplash.com/photo-1547549082-6bc09f2049ae?auto=format&fit=crop&w=1200&q=80';

        $activeQuery = array_filter([
            'search' => $filters['search'] ?? null,
            'category_id' => $filters['category_id'] ?? null,
            'transmission' => $filters['transmission'] ?? null,
            'min_passengers' => $filters['min_passengers'] ?? null,
            'sort' => ($filters['sort'] ?? 'latest') !== 'latest' ? $filters['sort'] : null,
            'start_date' => $filters['start_date'] ?? null,
            'end_date' => $filters['end_date'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        $buildCatalogUrl = function (array $overrides = [], array $remove = []) use ($activeQuery): string {
            $params = $activeQuery;
            foreach ($remove as $key) {
                unset($params[$key]);
            }
            foreach ($overrides as $key => $value) {
                if ($value === null || $value === '') {
                    unset($params[$key]);
                } else {
                    $params[$key] = $value;
                }
            }

            return route('vehicles.index', $params);
        };

        $selectedCategory = ! empty($filters['category_id'])
            ? $categories->firstWhere('id', (int) $filters['category_id'])
            : null;

        $activeChips = [];
        if (! empty($filters['search'])) {
            $activeChips[] = [
                'label' => 'Cari: "'.$filters['search'].'"',
                'remove_url' => $buildCatalogUrl([], ['search']),
            ];
        }
        if ($selectedCategory) {
            $activeChips[] = [
                'label' => 'Kategori: '.$selectedCategory->name,
                'remove_url' => $buildCatalogUrl([], ['category_id']),
            ];
        }
        if (! empty($filters['transmission'])) {
            $activeChips[] = [
                'label' => 'Transmisi: '.($filters['transmission'] === 'automatic' ? 'Matic' : 'Manual'),
                'remove_url' => $buildCatalogUrl([], ['transmission']),
            ];
        }
        if (! empty($filters['min_passengers'])) {
            $activeChips[] = [
                'label' => 'Kapasitas: min. '.$filters['min_passengers'].' orang',
                'remove_url' => $buildCatalogUrl([], ['min_passengers']),
            ];
        }
        if (! empty($filters['start_date']) && ! empty($filters['end_date']) && $rentalDays) {
            $startFormatted = \Carbon\Carbon::parse($filters['start_date'])->translatedFormat('d M Y');
            $endFormatted = \Carbon\Carbon::parse($filters['end_date'])->translatedFormat('d M Y');
            $activeChips[] = [
                'label' => 'Jadwal: '.$startFormatted.' – '.$endFormatted.' ('.$rentalDays.' hari)',
                'remove_url' => $buildCatalogUrl([], ['start_date', 'end_date']),
            ];
        }

        $detailParams = array_filter([
            'start_date' => $filters['start_date'] ?? null,
            'end_date' => $filters['end_date'] ?? null,
        ]);

        $isCustomer = auth()->check() && auth()->user()->isCustomer();
        $maxAdvanceDate = now()->startOfDay()->addDays(\App\Services\BookingService::MAX_ADVANCE_DAYS)->toDateString();
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
        {{-- Header & Quick Category Tabs --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-7">
            <div>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-[-0.025em] text-slate-900">
                    Katalog Mobil &amp; Motor
                </h1>
                <p class="mt-2 text-sm sm:text-base text-slate-600 max-w-[62ch]">
                    Pilih unit siap pakai, cek ketersediaan pada tanggal rencana perjalanan Anda, dan lihat perkiraan total biaya sewa secara langsung.
                </p>
            </div>

            <nav aria-label="Filter cepat kategori" class="inline-flex flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 bg-white p-1.5 shadow-2xs self-start lg:self-auto">
                <a
                    href="{{ $buildCatalogUrl(['category_id' => null]) }}"
                    @if (empty($filters['category_id'])) aria-current="page" @endif
                    class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs sm:text-sm font-semibold transition {{ empty($filters['category_id']) ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                >
                    <span>Semua</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums {{ empty($filters['category_id']) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                        {{ $totalAvailableCount }}
                    </span>
                </a>
                @foreach ($categories as $category)
                    @php
                        $isActiveCategory = (int) ($filters['category_id'] ?? 0) === $category->id;
                    @endphp
                    <a
                        href="{{ $buildCatalogUrl(['category_id' => $category->id]) }}"
                        @if ($isActiveCategory) aria-current="page" @endif
                        class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs sm:text-sm font-semibold transition {{ $isActiveCategory ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    >
                        <span>{{ $category->name }}</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums {{ $isActiveCategory ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                            {{ $category->available_vehicles_count }}
                        </span>
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- Filter Form --}}
        <form
            id="catalog-filter-form"
            method="GET"
            action="{{ route('vehicles.index') }}"
            class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-xs mb-6 space-y-4"
        >
            @if (! empty($filters['category_id']))
                <input type="hidden" name="category_id" value="{{ $filters['category_id'] }}">
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5">
                <div class="lg:col-span-4">
                    <label for="search" class="block text-xs font-semibold text-slate-600 mb-1.5">Cari unit</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            id="search"
                            type="text"
                            name="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="Nama, merek, atau tipe (Avanza, Vario...)"
                            maxlength="100"
                            class="w-full rounded-xl border border-slate-300 bg-white pl-9 pr-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"
                        >
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label for="transmission" class="block text-xs font-semibold text-slate-600 mb-1.5">Transmisi</label>
                    <select
                        id="transmission"
                        name="transmission"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"
                    >
                        <option value="">Semua Transmisi</option>
                        <option value="automatic" @selected(($filters['transmission'] ?? '') === 'automatic')>Automatic / Matic</option>
                        <option value="manual" @selected(($filters['transmission'] ?? '') === 'manual')>Manual</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="min_passengers" class="block text-xs font-semibold text-slate-600 mb-1.5">Kapasitas</label>
                    <select
                        id="min_passengers"
                        name="min_passengers"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"
                    >
                        <option value="">Semua</option>
                        <option value="2" @selected((int) ($filters['min_passengers'] ?? 0) === 2)>Min. 2 orang</option>
                        <option value="5" @selected((int) ($filters['min_passengers'] ?? 0) === 5)>Min. 5 orang</option>
                        <option value="7" @selected((int) ($filters['min_passengers'] ?? 0) === 7)>Min. 7 orang</option>
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="sort" class="block text-xs font-semibold text-slate-600 mb-1.5">Urutkan</label>
                    <select
                        id="sort"
                        name="sort"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"
                    >
                        <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Armada Terbaru</option>
                        <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Harga Terendah</option>
                        <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Harga Tertinggi</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 pt-3.5 border-t border-slate-100 items-end">
                <div class="lg:col-span-4">
                    <label for="start_date" class="block text-xs font-semibold text-slate-600 mb-1.5">Tanggal Mulai Sewa (Opsional)</label>
                    <input
                        id="start_date"
                        type="date"
                        name="start_date"
                        min="{{ date('Y-m-d') }}"
                        max="{{ $maxAdvanceDate }}"
                        value="{{ old('start_date', $filters['start_date'] ?? '') }}"
                        class="w-full rounded-xl border {{ $errors->has('start_date') ? 'border-rose-400' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm text-slate-900 tabular-nums focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"
                    >
                    @error('start_date')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="lg:col-span-4">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="end_date" class="block text-xs font-semibold text-slate-600">Tanggal Selesai Sewa (Opsional)</label>
                        <span
                            id="catalog-duration-pill"
                            class="text-[11px] font-semibold text-emerald-700 tabular-nums {{ $rentalDays ? '' : 'hidden' }}"
                        >
                            @if ($rentalDays)
                                {{ $rentalDays }} hari
                            @endif
                        </span>
                    </div>
                    <input
                        id="end_date"
                        type="date"
                        name="end_date"
                        min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                        value="{{ old('end_date', $filters['end_date'] ?? '') }}"
                        class="w-full rounded-xl border {{ $errors->has('end_date') ? 'border-rose-400' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm text-slate-900 tabular-nums focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/15"
                    >
                    @error('end_date')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2 lg:col-span-4 flex items-center gap-2.5">
                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 transition cursor-pointer"
                    >
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Terapkan Filter</span>
                    </button>
                    @if (! empty($activeQuery))
                        <a
                            href="{{ route('vehicles.index') }}"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Result Count & Active Filter Chips --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
            <p class="text-sm text-slate-600 tabular-nums">
                @if ($vehicles->total() > 0)
                    Menampilkan <span class="font-semibold text-slate-900">{{ $vehicles->firstItem() }}–{{ $vehicles->lastItem() }}</span> dari <span class="font-semibold text-slate-900">{{ $vehicles->total() }}</span> armada
                    @if ($rentalDays)
                        <span class="text-emerald-700 font-medium">tersedia pada jadwal pilihan ({{ $rentalDays }} hari)</span>
                    @endif
                @else
                    <span class="font-semibold text-slate-900">0</span> armada ditemukan
                @endif
            </p>

            @if (! empty($activeChips))
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($activeChips as $chip)
                        <a
                            href="{{ $chip['remove_url'] }}"
                            class="inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50/70 px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition"
                            title="Hapus filter ini"
                        >
                            <span>{{ $chip['label'] }}</span>
                            <svg class="h-3.5 w-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </a>
                    @endforeach
                    @if (count($activeChips) > 1)
                        <a href="{{ route('vehicles.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 underline underline-offset-2 ml-1">
                            Hapus semua
                        </a>
                    @endif
                </div>
            @endif
        </div>

        {{-- Vehicle Grid or Empty State --}}
        @if ($vehicles->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-14 text-center shadow-xs">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-bold text-slate-900">Belum ada armada yang cocok</h2>
                <p class="mt-1.5 text-sm text-slate-600 max-w-md mx-auto">
                    @if ($rentalDays)
                        Semua unit pada kategori atau spesifikasi pilihan sudah terpesan pada tanggal tersebut. Coba geser tanggal sewa atau longgarkan filter.
                    @else
                        Coba ubah kata kunci pencarian, kategori, transmisi, atau kapasitas penumpang Anda.
                    @endif
                </p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <a
                        href="{{ route('vehicles.index') }}"
                        class="inline-flex items-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition"
                    >
                        Lihat Semua Armada
                    </a>
                    @if ($rentalDays)
                        <a
                            href="{{ $buildCatalogUrl([], ['start_date', 'end_date']) }}"
                            class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Hapus Filter Tanggal
                        </a>
                    @endif
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($vehicles as $vehicle)
                    @php
                        $isMotorUnit = str_contains(strtolower((string) $vehicle->category?->name), 'motor');
                        $photoUrl = $vehicle->thumbnail_url ?? ($isMotorUnit ? $motorStockUrl : $carStockUrl);
                        $showUrl = route('vehicles.show', array_merge(['vehicle' => $vehicle], $detailParams));
                        $bookUrl = route('customer.bookings.create', array_merge(['vehicle' => $vehicle], $detailParams));
                        $estimatedTotal = $rentalDays ? (float) $vehicle->price_per_day * $rentalDays : null;
                    @endphp
                    <article class="group rounded-2xl border border-slate-200 bg-white overflow-hidden hover:border-indigo-200 hover:shadow-[0_14px_34px_-16px_rgba(15,23,42,0.16)] transition flex flex-col">
                        <a href="{{ $showUrl }}" class="relative aspect-[16/10] bg-slate-100 overflow-hidden block">
                            <img
                                src="{{ $photoUrl }}"
                                alt="{{ $vehicle->name }}"
                                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.03]"
                                loading="lazy"
                            >
                            <span class="absolute top-3 left-3 rounded-md bg-slate-900/85 px-2.5 py-1 text-[11px] font-semibold text-white">
                                {{ $vehicle->category?->name ?? 'Armada' }}
                            </span>
                            @if ($rentalDays)
                                <span class="absolute top-3 right-3 inline-flex items-center gap-1 rounded-full bg-emerald-600/95 px-2.5 py-1 text-[11px] font-semibold text-white shadow-2xs">
                                    <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                    Tersedia
                                </span>
                            @endif
                        </a>

                        <div class="p-5 flex-1 flex flex-col">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-bold text-slate-900 leading-snug">
                                        <a href="{{ $showUrl }}" class="hover:text-indigo-600 transition">
                                            {{ $vehicle->name }}
                                        </a>
                                    </h2>
                                    <p class="mt-0.5 text-xs text-slate-500 tabular-nums">
                                        {{ $vehicle->brand }} &middot; {{ $vehicle->type }} &middot; {{ $vehicle->production_year }}
                                    </p>
                                </div>
                                @if (! $rentalDays)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 shrink-0">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                        Siap
                                    </span>
                                @endif
                            </div>

                            <div class="mt-3.5 mb-5 flex flex-wrap gap-1.5 text-xs text-slate-600">
                                <span class="rounded-md bg-slate-100 px-2.5 py-1 capitalize">{{ $vehicle->transmission }}</span>
                                <span class="rounded-md bg-slate-100 px-2.5 py-1 capitalize">{{ $vehicle->fuel_type }}</span>
                                <span class="rounded-md bg-slate-100 px-2.5 py-1 tabular-nums">{{ $vehicle->passenger_capacity }} Penumpang</span>
                            </div>

                            <div class="mt-auto pt-4 border-t border-slate-100 flex items-end justify-between gap-3">
                                <div class="tabular-nums">
                                    <p class="text-lg font-extrabold text-indigo-600 leading-tight">
                                        Rp {{ number_format((float) $vehicle->price_per_day, 0, ',', '.') }}
                                        <span class="text-xs font-normal text-slate-500">/ hari</span>
                                    </p>
                                    @if ($estimatedTotal !== null)
                                        <p class="mt-1 text-xs font-semibold text-slate-700">
                                            Total {{ $rentalDays }} hari: <span class="text-slate-900">Rp {{ number_format($estimatedTotal, 0, ',', '.') }}</span>
                                        </p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <a
                                        href="{{ $showUrl }}"
                                        class="inline-flex items-center rounded-lg {{ $isCustomer ? 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' : 'bg-slate-900 text-white hover:bg-indigo-600' }} px-3.5 py-2 text-xs font-semibold transition"
                                    >
                                        Detail
                                    </a>
                                    @if ($isCustomer)
                                        <a
                                            href="{{ $bookUrl }}"
                                            class="inline-flex items-center rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700 transition"
                                        >
                                            Pesan
                                        </a>
                                    @endif
                                </div>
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

    <script>
        (function () {
            const startInput = document.getElementById('start_date');
            const endInput = document.getElementById('end_date');
            const durationPill = document.getElementById('catalog-duration-pill');

            if (!startInput || !endInput) return;

            const addDays = (dateStr, days) => {
                const date = new Date(dateStr + 'T00:00:00');
                date.setDate(date.getDate() + days);
                const y = date.getFullYear();
                const m = String(date.getMonth() + 1).padStart(2, '0');
                const d = String(date.getDate()).padStart(2, '0');
                return `${y}-${m}-${d}`;
            };

            const updateDuration = () => {
                if (!durationPill) return;
                if (!startInput.value || !endInput.value) {
                    durationPill.classList.add('hidden');
                    durationPill.textContent = '';
                    return;
                }
                const start = new Date(startInput.value + 'T00:00:00');
                const end = new Date(endInput.value + 'T00:00:00');
                const diff = Math.round((end - start) / 86400000);
                if (diff >= 1) {
                    durationPill.textContent = `${diff} hari`;
                    durationPill.classList.remove('hidden');
                } else {
                    durationPill.classList.add('hidden');
                    durationPill.textContent = '';
                }
            };

            startInput.addEventListener('change', () => {
                if (!startInput.value) {
                    endInput.value = '';
                    updateDuration();
                    return;
                }
                const nextDay = addDays(startInput.value, 1);
                endInput.min = nextDay;
                if (!endInput.value || endInput.value <= startInput.value) {
                    endInput.value = nextDay;
                }
                updateDuration();
            });

            endInput.addEventListener('change', () => {
                if (!endInput.value) {
                    startInput.value = '';
                } else if (!startInput.value) {
                    const today = startInput.min || new Date().toISOString().slice(0, 10);
                    startInput.value = today < endInput.value ? today : addDays(endInput.value, -1);
                }
                updateDuration();
            });

            if (startInput.value) {
                endInput.min = addDays(startInput.value, 1);
            }
            updateDuration();
        })();
    </script>
@endsection
