@extends('layouts.panel')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Admin</h1>
            <p class="mt-1 text-sm text-slate-600">Ringkasan operasional dan administrasi sistem RentRide.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Total Kendaraan</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['total_vehicles'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Total Customer</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['total_customers'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Total Petugas</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['total_staff'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Total Pemesanan</p>
                <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $stats['total_bookings'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Penyewaan Aktif</p>
                <p class="mt-2 text-3xl font-bold text-amber-600">{{ $stats['active_rentals'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Pembayaran Menunggu Verifikasi</p>
                <p class="mt-2 text-3xl font-bold text-rose-600">{{ $stats['pending_payments'] }}</p>
            </div>
            <div class="sm:col-span-2 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Total Pendapatan Terverifikasi</p>
                <p class="mt-2 text-3xl font-bold text-emerald-600">
                    Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Modul Administrasi</h2>
            <p class="mt-1 text-sm text-slate-600">
                Akses cepat pengelolaan armada kendaraan dan kategori.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('admin.vehicles.index') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                    Kelola Kendaraan
                </a>
                <a href="{{ route('admin.bookings.index') }}" class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 transition">
                    Kelola Pemesanan
                </a>
                <a href="{{ route('admin.payments.index') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition">
                    Verifikasi Pembayaran
                </a>
                <a href="{{ route('admin.rentals.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Kelola Penyewaan
                </a>
                <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Kelola Kategori
                </a>
                <a href="{{ route('vehicles.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Lihat Katalog Publik
                </a>
            </div>
        </div>
    </div>
@endsection
