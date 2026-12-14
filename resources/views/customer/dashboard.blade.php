@extends('layouts.app')

@section('title', 'Dashboard Customer')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Customer</h1>
            <p class="mt-1 text-sm text-slate-600">Halo, {{ $user->name }}. Pantau pemesanan dan penyewaan kendaraan Anda di sini.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Total Pemesanan</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['total_bookings'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Pemesanan Aktif</p>
                <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $stats['active_bookings'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Penyewaan Selesai</p>
                <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $stats['completed_bookings'] }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-900">Riwayat Pemesanan Terbaru</h2>
                <div class="flex items-center gap-4">
                    <a href="{{ route('customer.bookings.index') }}" class="text-sm font-medium text-slate-600 hover:text-indigo-600">
                        Semua Pemesanan
                    </a>
                    <a href="{{ route('vehicles.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                        Jelajahi Katalog &rarr;
                    </a>
                </div>
            </div>
            @if ($recentBookings->isEmpty())
                <div class="px-6 py-10 text-center text-sm text-slate-500">
                    Belum ada riwayat pemesanan kendaraan.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3">Kode Booking</th>
                                <th class="px-6 py-3">Kendaraan</th>
                                <th class="px-6 py-3">Periode</th>
                                <th class="px-6 py-3">Total</th>
                                <th class="px-6 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($recentBookings as $booking)
                                <tr>
                                    <td class="px-6 py-4 font-mono text-xs font-semibold">
                                        <a href="{{ route('customer.bookings.show', $booking) }}" class="text-indigo-600 hover:text-indigo-700 hover:underline">
                                            {{ $booking->booking_code }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">{{ $booking->vehicle?->name ?? '-' }}</td>
                                    <td class="px-6 py-4 text-slate-600">
                                        {{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }}
                                    </td>
                                    <td class="px-6 py-4 font-medium text-slate-900">
                                        Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                            {{ $booking->status->label() }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
