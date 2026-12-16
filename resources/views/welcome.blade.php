@extends('layouts.app')

@section('title', 'Sewa Mobil & Motor dengan Jadwal Pasti')

@section('content')
    @php
        $carStockUrl = 'https://images.unsplash.com/photo-1758411898280-2dc7c95e0ba7?auto=format&fit=crop&w=1200&q=80';
        $motorStockUrl = 'https://images.unsplash.com/photo-1547549082-6bc09f2049ae?auto=format&fit=crop&w=1200&q=80';
    @endphp

    {{-- 1. EDITORIAL PHOTOGRAPHIC HERO + DOCKED AVAILABILITY SEARCH BAR --}}
    <section class="relative">
        <div class="relative min-h-[540px] lg:min-h-[620px] flex items-center bg-slate-900 overflow-hidden">
            <img
                src="{{ asset('images/landing/hero-fleet.jpg') }}"
                alt="Armada mobil MPV dan motor matic siap sewa di garasi {{ $company['name'] }}"
                class="absolute inset-0 h-full w-full object-cover object-center lg:object-[75%_center]"
                fetchpriority="high"
            >
            {{-- Directional scrim ONLY where typography sits so the vehicles stay bright and sunlit --}}
            <div class="absolute inset-0 bg-gradient-to-r from-slate-950/92 via-slate-900/70 to-slate-900/15"></div>
            <div class="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-slate-950/80 to-transparent"></div>

            <div class="relative w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-28 sm:pt-20 sm:pb-32 lg:py-28">
                <div class="max-w-xl rr-reveal">
                    <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold tracking-[-0.03em] leading-[1.06] text-white">
                        Sewa mobil dan motor dengan jadwal pasti.
                    </h1>
                    <p class="mt-5 text-base sm:text-lg text-slate-200 leading-relaxed max-w-[46ch]">
                        Pilih unit siap pakai di {{ $company['name'] }}, kunci tanggal sewa tanpa risiko bentrok, dan ambil kendaraan setelah inspeksi kondisi bersama petugas.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-4">
                        <a href="{{ route('vehicles.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                            <span>Lihat Semua Armada</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                        @guest
                            <a href="{{ route('register') }}" class="inline-flex items-center rounded-lg border border-white/30 bg-slate-900/45 px-5 py-3 text-sm font-semibold text-white hover:bg-white/15 transition">
                                Daftar Customer
                            </a>
                        @else
                            <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="inline-flex items-center rounded-lg border border-white/30 bg-slate-900/45 px-5 py-3 text-sm font-semibold text-white hover:bg-white/15 transition">
                                Buka Dashboard {{ auth()->user()->role->label() }}
                            </a>
                        @endguest
                    </div>
                </div>
            </div>
        </div>

        {{-- Docked Horizontal Availability Search Bar (Centered on Section 1 / Section 2 Seam) --}}
        <div class="relative z-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 sm:-mt-10 rr-reveal-delay">
            <form
                method="GET"
                action="{{ route('vehicles.index') }}"
                class="rounded-2xl bg-white border border-slate-200 shadow-[0_20px_50px_-18px_rgba(15,23,42,0.22)] p-3 sm:p-4"
            >
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 lg:gap-0 lg:divide-x lg:divide-slate-200 items-center">
                    <div class="lg:col-span-3 lg:px-4">
                        <label for="hero_category" class="block text-xs font-semibold text-slate-500 mb-1">Kategori</label>
                        <select
                            id="hero_category"
                            name="category_id"
                            class="w-full bg-transparent text-sm font-semibold text-slate-900 py-1.5 focus:outline-none cursor-pointer"
                        >
                            <option value="">Semua Mobil &amp; Motor</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">
                                    {{ $category->name }} ({{ $category->available_vehicles_count }} unit)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3 lg:px-4">
                        <label for="hero_start_date" class="block text-xs font-semibold text-slate-500 mb-1">Tanggal Mulai</label>
                        <input
                            id="hero_start_date"
                            name="start_date"
                            type="date"
                            min="{{ date('Y-m-d') }}"
                            value="{{ date('Y-m-d') }}"
                            class="w-full bg-transparent text-sm font-semibold text-slate-900 tabular-nums py-1.5 focus:outline-none"
                        >
                    </div>

                    <div class="lg:col-span-3 lg:px-4">
                        <div class="flex items-center justify-between mb-1">
                            <label for="hero_end_date" class="block text-xs font-semibold text-slate-500">Tanggal Selesai</label>
                            <span id="hero-duration-pill" class="text-[11px] font-semibold text-emerald-700 tabular-nums">1 hari</span>
                        </div>
                        <input
                            id="hero_end_date"
                            name="end_date"
                            type="date"
                            min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                            value="{{ date('Y-m-d', strtotime('+1 day')) }}"
                            class="w-full bg-transparent text-sm font-semibold text-slate-900 tabular-nums py-1.5 focus:outline-none"
                        >
                    </div>

                    <div class="lg:col-span-3 lg:pl-4 flex items-center gap-2.5 pt-2 sm:pt-0 sm:col-span-2 lg:col-span-3">
                        <label for="hero_transmission" class="sr-only">Transmisi</label>
                        <select
                            id="hero_transmission"
                            name="transmission"
                            class="hidden sm:block lg:hidden xl:block w-28 shrink-0 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2.5 text-xs font-semibold text-slate-700 focus:outline-none"
                        >
                            <option value="">Transmisi</option>
                            <option value="automatic">Matic</option>
                            <option value="manual">Manual</option>
                        </select>
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white hover:bg-indigo-700 transition cursor-pointer">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <span>Cari Armada</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    {{-- 2. EDITORIAL PHOTOGRAPHIC CATEGORY SPLIT (MOBIL & MOTOR — VERIFIED UNSPLASH PHOTOS) --}}
    @if ($categories->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-12">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-[-0.02em] text-slate-900">
                    Pilih jenis kendaraan untuk perjalanan Anda
                </h2>
                <a href="{{ route('vehicles.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700 transition">
                    Buka katalog lengkap &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach ($categories as $category)
                    @php
                        $isMotor = str_contains(strtolower($category->name), 'motor');
                        $catImage = $isMotor ? $motorStockUrl : $carStockUrl;
                    @endphp
                    <a
                        href="{{ route('vehicles.index', ['category_id' => $category->id]) }}"
                        class="group relative aspect-[16/10] rounded-2xl overflow-hidden bg-slate-900 block shadow-sm"
                    >
                        <img
                            src="{{ $catImage }}"
                            alt="Kategori sewa {{ $category->name }}"
                            class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.03]"
                            loading="lazy"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/40 to-transparent"></div>

                        <div class="absolute inset-x-0 bottom-0 p-6 sm:p-7 flex items-end justify-between gap-4">
                            <div>
                                <h3 class="text-2xl sm:text-3xl font-extrabold text-white tracking-[-0.02em]">
                                    Sewa {{ $category->name }}
                                </h3>
                                <p class="mt-1 text-sm text-slate-200 max-w-md line-clamp-2">
                                    {{ $category->description ?: 'Unit terawat dan siap jalan untuk kebutuhan harian hingga luar kota.' }}
                                </p>
                                <div class="mt-3 flex flex-wrap items-center gap-3 text-xs font-semibold tabular-nums">
                                    <span class="rounded-full bg-white/15 backdrop-blur-xs px-3 py-1 text-white">
                                        {{ $category->available_vehicles_count }} unit tersedia
                                    </span>
                                    @if ($category->min_price)
                                        <span class="text-indigo-200">
                                            Mulai Rp {{ number_format((float) $category->min_price, 0, ',', '.') }} / hari
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-slate-900 group-hover:bg-indigo-600 group-hover:text-white transition">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 3. ARMADA SIAP JALAN (FEATURED FLEET WITH INSTANT FILTER TABS) --}}
    @if ($featuredVehicles->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 border-t border-slate-200/80">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-9">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-[-0.02em] text-slate-900">
                        Armada siap jalan hari ini
                    </h2>
                    <p class="mt-1.5 text-sm text-slate-600 max-w-[60ch]">
                        Harga berlaku per 24 jam sejak serah terima. Klik unit untuk mengecek ketersediaan tanggal spesifik.
                    </p>
                </div>

                <div class="inline-flex flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 bg-white p-1 self-start md:self-auto" role="tablist" aria-label="Filter kategori armada">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="true"
                        data-vehicle-tab="all"
                        class="vehicle-tab-btn rounded-lg bg-indigo-600 px-4 py-1.5 text-xs font-semibold text-white transition cursor-pointer"
                    >
                        Semua
                    </button>
                    @foreach ($categories as $category)
                        <button
                            type="button"
                            role="tab"
                            aria-selected="false"
                            data-vehicle-tab="{{ $category->id }}"
                            class="vehicle-tab-btn rounded-lg px-4 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 transition cursor-pointer"
                        >
                            {{ $category->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($featuredVehicles as $vehicle)
                    @php
                        $isMotorUnit = str_contains(strtolower((string) $vehicle->category?->name), 'motor');
                        $photoUrl = $vehicle->thumbnail_url ?? ($isMotorUnit ? $motorStockUrl : $carStockUrl);
                    @endphp
                    <article
                        data-vehicle-category="{{ $vehicle->category_id }}"
                        class="featured-vehicle-card group rounded-2xl border border-slate-200 bg-white overflow-hidden hover:border-indigo-200 hover:shadow-[0_14px_34px_-16px_rgba(15,23,42,0.16)] transition flex flex-col"
                    >
                        <a href="{{ route('vehicles.show', $vehicle) }}" class="relative aspect-[16/10] bg-slate-100 overflow-hidden block">
                            <img
                                src="{{ $photoUrl }}"
                                alt="{{ $vehicle->name }}"
                                class="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.03]"
                                loading="lazy"
                            >
                            <span class="absolute top-3 left-3 rounded-md bg-slate-900/85 px-2.5 py-1 text-[11px] font-semibold text-white">
                                {{ $vehicle->category?->name ?? 'Armada' }}
                            </span>
                        </a>

                        <div class="p-5 flex-1 flex flex-col">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-lg font-bold text-slate-900 leading-snug">
                                        <a href="{{ route('vehicles.show', $vehicle) }}" class="hover:text-indigo-600 transition">
                                            {{ $vehicle->name }}
                                        </a>
                                    </h3>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $vehicle->brand }} &middot; {{ $vehicle->type }} &middot; {{ $vehicle->production_year }}
                                    </p>
                                </div>
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 shrink-0">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                    Tersedia
                                </span>
                            </div>

                            <p class="mt-3.5 text-xs text-slate-600 capitalize">
                                {{ $vehicle->transmission }} &middot; {{ $vehicle->fuel_type }} &middot; {{ $vehicle->passenger_capacity }} penumpang
                            </p>

                            <div class="mt-auto pt-4 border-t border-slate-100 mt-5 flex items-center justify-between gap-3">
                                <div class="tabular-nums">
                                    <span class="text-lg font-extrabold text-indigo-600">
                                        Rp {{ number_format((float) $vehicle->price_per_day, 0, ',', '.') }}
                                    </span>
                                    <span class="text-xs text-slate-500">/ hari</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('vehicles.show', $vehicle) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        Detail
                                    </a>
                                    @if (auth()->check() && auth()->user()->isCustomer())
                                        <a href="{{ route('customer.bookings.create', $vehicle) }}" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700 transition">
                                            Pesan
                                        </a>
                                    @else
                                        <a href="{{ route('vehicles.show', $vehicle) }}" class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-600 transition">
                                            Cek Jadwal
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-10 flex justify-center">
                <a href="{{ route('vehicles.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-900 hover:border-indigo-300 hover:text-indigo-600 transition">
                    <span>Lihat seluruh {{ $stats['available_vehicles'] }} armada di katalog</span>
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>
        </section>
    @endif

    {{-- 4. OPERATIONAL PROOF SECTION --}}
    <section class="bg-slate-100/80 border-y border-slate-200 py-16 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                <div class="lg:col-span-5">
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-[-0.02em] text-slate-900 leading-tight">
                        Transparan dari kunci jadwal sampai unit kembali
                    </h2>
                    <p class="mt-4 text-sm sm:text-base text-slate-600 leading-relaxed max-w-[46ch]">
                        Semua tahap penyewaan dicatat rapi dalam satu sistem agar pelanggan dan petugas selalu memiliki acuan yang sama.
                    </p>

                    <dl class="mt-8 divide-y divide-slate-200 border-y border-slate-200">
                        <div class="py-4">
                            <dt class="text-sm font-bold text-slate-900">Kunci jadwal anti-bentrok</dt>
                            <dd class="mt-1 text-sm text-slate-600">
                                Sistem memeriksa bentrok tanggal secara atomik sebelum booking disimpan. Pesanan yang melewati batas bayar {{ $company['expiry_minutes'] }} menit otomatis dilepas.
                            </dd>
                        </div>
                        <div class="py-4">
                            <dt class="text-sm font-bold text-slate-900">Harga terkunci saat pemesanan</dt>
                            <dd class="mt-1 text-sm text-slate-600">
                                Tarif per hari dan total sewa disimpan langsung pada kode booking Anda sehingga tidak berubah hingga perjalanan selesai.
                            </dd>
                        </div>
                        <div class="py-4">
                            <dt class="text-sm font-bold text-slate-900">Berita acara inspeksi bergambar</dt>
                            <dd class="mt-1 text-sm text-slate-600">
                                Petugas mencatat kondisi fisik, bahan bakar, kelengkapan, dan foto unit sebelum serta sesudah sewa secara terbuka.
                            </dd>
                        </div>
                    </dl>
                </div>

                {{-- Concrete Operational Flow Artifact --}}
                <div class="lg:col-span-7">
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-5 border-b border-slate-200">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Standar Alur Transaksi {{ $company['name'] }}</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Contoh alur status yang Anda pantau langsung dari akun Customer</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                Terdokumentasi
                            </span>
                        </div>

                        <ol class="mt-6 space-y-5">
                            <li class="flex items-start gap-4">
                                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white tabular-nums">1</span>
                                <div class="flex-1 pb-5 border-b border-slate-100">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-bold text-slate-900">Pilih unit &amp; kunci tanggal</p>
                                        <span class="text-xs font-semibold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-md">Menunggu Pembayaran</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                                        Anda menerima kode booking unik beserta nominal pasti dan rekening transfer bank resmi.
                                    </p>
                                </div>
                            </li>
                            <li class="flex items-start gap-4">
                                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white tabular-nums">2</span>
                                <div class="flex-1 pb-5 border-b border-slate-100">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-bold text-slate-900">Unggah bukti transfer &amp; verifikasi admin</p>
                                        <span class="text-xs font-semibold text-indigo-700 bg-indigo-50 px-2.5 py-0.5 rounded-md">Terkonfirmasi</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                                        Bukti transfer tersimpan di penyimpanan privat. Begitu diverifikasi admin, jadwal pengambilan otomatis aktif untuk petugas.
                                    </p>
                                </div>
                            </li>
                            <li class="flex items-start gap-4">
                                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white tabular-nums">3</span>
                                <div class="flex-1 pb-5 border-b border-slate-100">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-bold text-slate-900">Verifikasi identitas &amp; inspeksi serah terima</p>
                                        <span class="text-xs font-semibold text-slate-700 bg-slate-100 px-2.5 py-0.5 rounded-md">Sedang Disewa</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                                        Petugas memeriksa KTP/SIM asli, mencatat kondisi bodi, level bahan bakar, serta foto sebelum kendaraan dibawa.
                                    </p>
                                </div>
                            </li>
                            <li class="flex items-start gap-4">
                                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xs font-bold text-white tabular-nums">4</span>
                                <div class="flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-bold text-slate-900">Inspeksi pengembalian &amp; transaksi selesai</p>
                                        <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-md">Selesai</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600 leading-relaxed">
                                        Unit dicek kembali bersama penyewa. Toleransi keterlambatan {{ $company['grace_minutes'] }} menit berlaku otomatis sesuai kebijakan.
                                    </p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. PERTANYAAN UMUM (EDITORIAL ASYMMETRIC HAIRLINE ACCORDION) --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-20">
        @php
            $faqs = [
                [
                    'q' => 'Apa saja syarat dokumen untuk mengambil kendaraan?',
                    'a' => 'Cukup daftar akun Customer di '.$company['name'].' dan tunjukkan KTP asli serta SIM aktif (SIM A untuk mobil, SIM C untuk motor) kepada petugas saat serah terima unit.',
                ],
                [
                    'q' => 'Bagaimana perhitungan durasi sewa 1 hari?',
                    'a' => 'Durasi sewa dihitung dari selisih tanggal mulai dan tanggal selesai (minimal 1 hari). Satu hari sewa setara 24 jam sejak waktu serah terima dicatat oleh petugas.',
                ],
                [
                    'q' => 'Berapa lama batas waktu pembayaran setelah booking dibuat?',
                    'a' => 'Anda memiliki waktu '.$company['expiry_minutes'].' menit untuk melakukan transfer bank manual dan mengunggah bukti pembayaran. Lewat dari batas tersebut, sistem membatalkan booking otomatis agar jadwal kembali terbuka.',
                ],
                [
                    'q' => 'Bagaimana ketentuan jika pengembalian kendaraan terlambat?',
                    'a' => 'Kami menyediakan toleransi keterlambatan selama '.$company['grace_minutes'].' menit. Setelah melewati toleransi, berlaku denda keterlambatan Rp '.number_format($company['late_fee_per_hour'], 0, ',', '.').' per jam sesuai kebijakan yang berlaku.',
                ],
                [
                    'q' => 'Apakah pesanan bisa dibatalkan jika rencana berubah?',
                    'a' => 'Bisa. Anda dapat membatalkan pesanan langsung dari halaman detail pemesanan selama statusnya masih Menunggu Pembayaran atau Menunggu Verifikasi admin.',
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12">
            <div class="lg:col-span-4">
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-[-0.02em] text-slate-900">
                    Pertanyaan yang sering diajukan
                </h2>
                <p class="mt-3 text-sm text-slate-600 leading-relaxed">
                    Masih ada hal yang ingin dipastikan sebelum memesan? Hubungi kami di
                    <span class="font-semibold text-slate-900 tabular-nums">{{ $company['phone'] }}</span>.
                </p>
            </div>

            <div class="lg:col-span-8 divide-y divide-slate-200 border-y border-slate-200">
                @foreach ($faqs as $index => $faq)
                    <div>
                        <button
                            type="button"
                            data-faq-trigger="faq-{{ $index }}"
                            aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                            class="w-full py-5 text-left flex items-center justify-between gap-4 hover:text-indigo-600 transition cursor-pointer"
                        >
                            <span class="text-sm sm:text-base font-bold text-slate-900">{{ $faq['q'] }}</span>
                            <svg data-faq-icon="faq-{{ $index }}" class="h-5 w-5 text-slate-400 shrink-0 transition-transform duration-200 {{ $index === 0 ? 'rotate-180 text-indigo-600' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="faq-{{ $index }}" class="{{ $index === 0 ? '' : 'hidden' }} pb-5 pr-8 text-sm text-slate-600 leading-relaxed max-w-[68ch]">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. GROUNDED ARCHITECTURAL CLOSING BAND --}}
    <section class="bg-slate-900 text-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-16">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-8">
                <div class="max-w-2xl">
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-[-0.02em] text-white">
                        Siap berangkat? Cek jadwal armada hari ini.
                    </h2>
                    <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-300">
                        <span>Telepon: <strong class="text-white tabular-nums">{{ $company['phone'] }}</strong></span>
                        <span>Garasi: <strong class="text-white">{{ $company['address'] }}</strong></span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('vehicles.index') }}" class="inline-flex items-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white hover:bg-indigo-500 transition">
                        Buka Katalog Armada
                    </a>
                    @guest
                        <a href="{{ route('register') }}" class="inline-flex items-center rounded-xl border border-white/25 px-6 py-3 text-sm font-semibold text-white hover:bg-white/10 transition">
                            Daftar Customer
                        </a>
                    @endguest
                </div>
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const startInput = document.getElementById('hero_start_date');
            const endInput = document.getElementById('hero_end_date');
            const durationPill = document.getElementById('hero-duration-pill');

            function updateDuration() {
                if (!startInput?.value || !endInput?.value || !durationPill) return;
                const start = new Date(startInput.value + 'T00:00:00');
                const end = new Date(endInput.value + 'T00:00:00');
                const days = Math.round((end - start) / (1000 * 60 * 60 * 24));
                durationPill.textContent = days > 0 ? days + ' hari' : 'Pilih tanggal';
            }

            startInput?.addEventListener('change', function () {
                if (!startInput.value || !endInput) return;
                const startDate = new Date(startInput.value + 'T00:00:00');
                const nextDay = new Date(startDate);
                nextDay.setDate(nextDay.getDate() + 1);
                const nextDayStr = nextDay.toISOString().split('T')[0];

                endInput.min = nextDayStr;
                if (!endInput.value || endInput.value <= startInput.value) {
                    endInput.value = nextDayStr;
                }
                updateDuration();
            });

            endInput?.addEventListener('change', updateDuration);
            updateDuration();

            // Instant category filter tabs for Featured Vehicles
            const tabButtons = document.querySelectorAll('.vehicle-tab-btn');
            const vehicleCards = document.querySelectorAll('.featured-vehicle-card');

            tabButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const target = btn.getAttribute('data-vehicle-tab');

                    tabButtons.forEach(function (other) {
                        other.classList.remove('bg-indigo-600', 'text-white');
                        other.classList.add('text-slate-600');
                        other.setAttribute('aria-selected', 'false');
                    });

                    btn.classList.add('bg-indigo-600', 'text-white');
                    btn.classList.remove('text-slate-600');
                    btn.setAttribute('aria-selected', 'true');

                    vehicleCards.forEach(function (card) {
                        const catId = card.getAttribute('data-vehicle-category');
                        card.classList.toggle('hidden', target !== 'all' && catId !== target);
                    });
                });
            });

            // FAQ Accordion toggle
            document.querySelectorAll('[data-faq-trigger]').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    const targetId = trigger.getAttribute('data-faq-trigger');
                    const panel = document.getElementById(targetId);
                    const icon = document.querySelector('[data-faq-icon="' + targetId + '"]');
                    if (!panel) return;

                    const isHidden = panel.classList.toggle('hidden');
                    trigger.setAttribute('aria-expanded', String(!isHidden));
                    icon?.classList.toggle('rotate-180', !isHidden);
                    icon?.classList.toggle('text-indigo-600', !isHidden);
                });
            });
        });
    </script>
@endsection
