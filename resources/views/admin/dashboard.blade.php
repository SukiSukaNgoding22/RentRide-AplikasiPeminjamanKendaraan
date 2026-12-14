@extends('layouts.panel')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Admin</h1>
            <p class="mt-1 text-sm text-slate-600">Ringkasan operasional, statistik transaksi, dan administrasi sistem RentRide.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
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

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Kendaraan Terpopuler --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
                <div class="border-b border-slate-200 px-6 py-4 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Kendaraan Paling Sering Disewa</h2>
                    <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                        Lihat Laporan &rarr;
                    </a>
                </div>
                @if ($topVehicles->isEmpty())
                    <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada data penyewaan.</div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($topVehicles as $item)
                            <li class="px-6 py-3.5 flex items-center justify-between gap-3 text-sm">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $item->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->category_name ?? '-' }} &middot; <span class="font-mono">{{ $item->plate_number }}</span></p>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-indigo-600">{{ $item->rental_count }}x sewa</p>
                                    <p class="text-xs text-slate-500">{{ $item->total_days }} hari</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Booking Terbaru --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
                <div class="border-b border-slate-200 px-6 py-4 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Pemesanan Terbaru</h2>
                    <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                        Semua Booking &rarr;
                    </a>
                </div>
                @if ($recentBookings->isEmpty())
                    <div class="px-6 py-8 text-center text-sm text-slate-500">Belum ada pemesanan masuk.</div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentBookings as $booking)
                            <li class="px-6 py-3.5 flex items-center justify-between gap-3 text-sm">
                                <div>
                                    <a href="{{ route('admin.bookings.show', $booking) }}" class="font-mono text-xs font-bold text-indigo-600 hover:underline">
                                        {{ $booking->booking_code }}
                                    </a>
                                    <p class="text-xs text-slate-600">{{ $booking->user?->name ?? '-' }} &middot; {{ $booking->vehicle?->name ?? '-' }}</p>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                        {{ $booking->status->label() }}
                                    </span>
                                    <p class="mt-0.5 text-xs font-medium text-slate-800">Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection
