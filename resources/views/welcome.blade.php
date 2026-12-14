@extends('layouts.app')

@section('title', 'Sewa Mobil & Motor Online')

@section('content')
    <section class="bg-gradient-to-b from-indigo-50/70 to-slate-50 border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
            <div class="max-w-3xl">
                <span class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                    Penyewaan Mobil &amp; Motor Terintegrasi
                </span>
                <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900">
                    Sewa kendaraan lebih mudah, terjadwal, dan transparan bersama RentRide.
                </h1>
                <p class="mt-5 text-lg text-slate-600 leading-relaxed">
                    Pilih mobil atau motor sesuai kebutuhan perjalanan Anda, cek ketersediaan berdasarkan tanggal secara akurat,
                    dan pantau proses verifikasi hingga serah terima kendaraan dalam satu platform.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ route('vehicles.index') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                        Jelajahi Katalog Kendaraan
                    </a>
                    @guest
                        <a href="{{ route('register') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 transition">
                            Daftar Sebagai Customer
                        </a>
                    @else
                        <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-100 transition">
                            Buka Dashboard {{ auth()->user()->role->label() }}
                        </a>
                    @endguest
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-bold text-slate-900">1. Pilih &amp; Cek Jadwal</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Jelajahi katalog mobil dan motor lengkap dengan harga per hari, kapasitas, transmisi, dan validasi jadwal anti bentrok.
                </p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-bold text-slate-900">2. Booking &amp; Verifikasi</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Lakukan pemesanan online, unggah bukti transfer bank secara aman, dan pantau status verifikasi dari admin.
                </p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-bold text-slate-900">3. Inspeksi &amp; Serah Terima</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Kondisi kendaraan dicatat lengkap sebelum dan sesudah penyewaan oleh petugas demi kenyamanan bersama.
                </p>
            </div>
        </div>
    </section>
@endsection
