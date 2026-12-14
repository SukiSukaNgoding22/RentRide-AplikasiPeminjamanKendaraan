@extends('layouts.panel')

@section('title', 'Dashboard Petugas')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Petugas</h1>
            <p class="mt-1 text-sm text-slate-600">Pantau jadwal serah terima, pemeriksaan kondisi, dan pengembalian kendaraan.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Terjadwal (Siap Serah Terima)</p>
                <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $stats['scheduled_rentals'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Sedang Disewa</p>
                <p class="mt-2 text-3xl font-bold text-amber-600">{{ $stats['ongoing_rentals'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Sudah Dikembalikan</p>
                <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $stats['returned_rentals'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <p class="text-sm font-medium text-slate-500">Total Inspeksi Tercatat</p>
                <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['total_inspections'] }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-4 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-900">Jadwal Penyewaan Aktif</h2>
                <a href="{{ route('staff.rentals.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                    Lihat Semua Jadwal &rarr;
                </a>
            </div>
            @if ($upcomingRentals->isEmpty())
                <div class="px-6 py-10 text-center text-sm text-slate-500">
                    Belum ada jadwal serah terima atau pengembalian kendaraan.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3">Kode Booking</th>
                                <th class="px-6 py-3">Customer</th>
                                <th class="px-6 py-3">Kendaraan</th>
                                <th class="px-6 py-3">Status Rental</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($upcomingRentals as $rental)
                                <tr>
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-slate-900">
                                        {{ $rental->booking?->booking_code ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">{{ $rental->booking?->user?->name ?? '-' }}</td>
                                    <td class="px-6 py-4 text-slate-700">{{ $rental->booking?->vehicle?->name ?? '-' }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                            {{ $rental->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('staff.rentals.show', $rental) }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 transition">
                                            Proses
                                        </a>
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
