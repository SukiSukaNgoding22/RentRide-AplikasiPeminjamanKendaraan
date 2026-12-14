@extends('layouts.app')

@section('title', $vehicle->name)

@section('content')
    @php
        $orderedImages = $vehicle->images->sortByDesc('is_primary')->values();
        $mainImage = $orderedImages->first();
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-6">
            <a href="{{ route('vehicles.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Kembali ke Katalog</a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-xs">
                    <div class="aspect-[16/10] bg-slate-100">
                        @if ($mainImage)
                            <img id="main-vehicle-photo" src="{{ $mainImage->url }}" alt="{{ $vehicle->name }}" class="h-full w-full object-cover">
                        @else
                            <div class="h-full w-full flex flex-col items-center justify-center text-slate-400 bg-gradient-to-br from-slate-100 to-slate-200">
                                <span class="text-lg font-semibold">{{ $vehicle->brand }}</span>
                                <span class="text-sm mt-1">Belum ada foto kendaraan</span>
                            </div>
                        @endif
                    </div>

                    @if ($orderedImages->count() > 1)
                        <div class="p-4 border-t border-slate-100 flex items-center gap-3 overflow-x-auto">
                            @foreach ($orderedImages as $img)
                                <button
                                    type="button"
                                    data-gallery-thumb="{{ $img->url }}"
                                    class="h-16 w-24 shrink-0 rounded-lg overflow-hidden border-2 {{ $loop->first ? 'border-indigo-600' : 'border-transparent hover:border-slate-300' }} cursor-pointer transition"
                                >
                                    <img src="{{ $img->url }}" alt="{{ $vehicle->name }}" class="h-full w-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="inline-flex rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                            {{ $vehicle->category?->name ?? '-' }}
                        </span>
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $vehicle->status === \App\Enums\VehicleStatus::Available ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ $vehicle->status->label() }}
                        </span>
                    </div>

                    <h1 class="text-3xl font-extrabold text-slate-900">{{ $vehicle->name }}</h1>
                    <p class="mt-1 text-sm text-slate-500">{{ $vehicle->brand }} &middot; {{ $vehicle->type }} &middot; Tahun {{ $vehicle->production_year }}</p>

                    <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 gap-4 border-y border-slate-100 py-5 text-sm">
                        <div>
                            <p class="text-xs text-slate-500">Transmisi</p>
                            <p class="mt-0.5 font-semibold text-slate-900 capitalize">{{ $vehicle->transmission }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Bahan Bakar</p>
                            <p class="mt-0.5 font-semibold text-slate-900 capitalize">{{ $vehicle->fuel_type }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Kapasitas</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{{ $vehicle->passenger_capacity }} Penumpang</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Tahun Produksi</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{{ $vehicle->production_year }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Nomor Plat</p>
                            <p class="mt-0.5 font-mono font-semibold text-slate-900">{{ $vehicle->plate_number }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Tipe</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{{ $vehicle->type }}</p>
                        </div>
                    </div>

                    <div class="mt-6">
                        <h2 class="text-base font-bold text-slate-900">Deskripsi Kendaraan</h2>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                            {{ $vehicle->description ?: 'Belum ada deskripsi tambahan untuk kendaraan ini.' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sticky top-24">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Harga Sewa</p>
                    <p class="mt-1 text-3xl font-extrabold text-indigo-600">
                        Rp {{ number_format((float) $vehicle->price_per_day, 0, ',', '.') }}
                        <span class="text-sm font-normal text-slate-500">/ hari</span>
                    </p>

                    <hr class="my-5 border-slate-200">

                    <h2 class="text-base font-bold text-slate-900">Cek Ketersediaan &amp; Estimasi</h2>
                    <p class="mt-1 text-xs text-slate-500">Pilih periode penyewaan untuk mengecek ketersediaan jadwal kendaraan.</p>

                    <form method="GET" action="{{ route('vehicles.show', $vehicle) }}" class="mt-4 space-y-4">
                        <div>
                            <label for="start_date" class="block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                            <input
                                id="start_date"
                                name="start_date"
                                type="date"
                                min="{{ date('Y-m-d') }}"
                                value="{{ old('start_date', request('start_date')) }}"
                                required
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                            >
                            @error('start_date')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="end_date" class="block text-sm font-medium text-slate-700">Tanggal Selesai</label>
                            <input
                                id="end_date"
                                name="end_date"
                                type="date"
                                min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                                value="{{ old('end_date', request('end_date')) }}"
                                required
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                            >
                            @error('end_date')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                            Cek Ketersediaan
                        </button>
                    </form>

                    @if ($availability !== null && $estimate !== null)
                        <div class="mt-5 rounded-xl border p-4 {{ $availability ? 'border-emerald-200 bg-emerald-50' : 'border-rose-200 bg-rose-50' }}">
                            @if ($availability)
                                <p class="text-sm font-bold text-emerald-800">Kendaraan Tersedia!</p>
                                <dl class="mt-2 space-y-1 text-xs text-emerald-900">
                                    <div class="flex justify-between">
                                        <dt>Durasi Sewa</dt>
                                        <dd class="font-semibold">{{ $estimate['total_days'] }} hari</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt>Estimasi Total</dt>
                                        <dd class="font-bold text-sm">Rp {{ number_format($estimate['total_price'], 0, ',', '.') }}</dd>
                                    </div>
                                </dl>
                                <div class="mt-4">
                                    @guest
                                        <p class="text-xs text-emerald-800">
                                            <a href="{{ route('login') }}" class="font-semibold underline">Masuk</a> atau
                                            <a href="{{ route('register') }}" class="font-semibold underline">daftar sebagai customer</a>
                                            untuk memesan kendaraan ini.
                                        </p>
                                    @elseif (auth()->user()->isCustomer())
                                        <a
                                            href="{{ route('customer.bookings.create', ['vehicle' => $vehicle, 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}"
                                            class="block w-full text-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                                        >
                                            Lanjut ke Pemesanan
                                        </a>
                                    @else
                                        <p class="text-xs text-emerald-700">
                                            Pemesanan hanya dapat dilakukan menggunakan akun Customer.
                                        </p>
                                    @endguest
                                </div>
                            @else
                                <p class="text-sm font-bold text-rose-800">Tidak Tersedia pada Tanggal Ini</p>
                                <p class="mt-1 text-xs text-rose-700">
                                    Kendaraan sedang dalam perawatan atau sudah memiliki jadwal pemesanan lain pada periode tersebut. Silakan pilih tanggal lain.
                                </p>
                            @endif
                        </div>
                    @elseif ($vehicle->status === \App\Enums\VehicleStatus::Available)
                        <div class="mt-5 pt-5 border-t border-slate-100">
                            @guest
                                <a href="{{ route('login') }}" class="block w-full text-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                                    Masuk untuk Memesan
                                </a>
                            @elseif (auth()->user()->isCustomer())
                                <a href="{{ route('customer.bookings.create', $vehicle) }}" class="block w-full text-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition">
                                    Langsung ke Form Pemesanan
                                </a>
                            @endguest
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($orderedImages->count() > 1)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const mainPhoto = document.getElementById('main-vehicle-photo');
                const thumbs = document.querySelectorAll('[data-gallery-thumb]');

                thumbs.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        if (mainPhoto) {
                            mainPhoto.src = btn.getAttribute('data-gallery-thumb');
                        }
                        thumbs.forEach(function (item) {
                            item.classList.remove('border-indigo-600');
                            item.classList.add('border-transparent');
                        });
                        btn.classList.remove('border-transparent');
                        btn.classList.add('border-indigo-600');
                    });
                });
            });
        </script>
    @endif
@endsection
