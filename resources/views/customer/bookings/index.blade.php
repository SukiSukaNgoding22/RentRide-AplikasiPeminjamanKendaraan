@extends('layouts.app')

@section('title', 'Riwayat Pemesanan')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Riwayat Pemesanan Saya</h1>
                <p class="mt-1 text-sm text-slate-600">Pantau status pemesanan, batas waktu pembayaran, dan jadwal sewa kendaraan Anda.</p>
            </div>
            <a href="{{ route('vehicles.index') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                + Pesan Kendaraan
            </a>
        </div>

        <form method="GET" action="{{ route('customer.bookings.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs mb-6 flex flex-wrap items-center gap-3">
            <select name="status" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                <option value="">Semua Status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                        {{ $status->label() }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">
                Filter
            </button>
            @if (! empty($filters['status']))
                <a href="{{ route('customer.bookings.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 transition">
                    Reset
                </a>
            @endif
        </form>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            @if ($bookings->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-semibold text-slate-800">Belum ada pemesanan</p>
                    <p class="mt-1 text-sm text-slate-500">Pilih kendaraan favorit Anda dari katalog untuk membuat pemesanan pertama.</p>
                    <a href="{{ route('vehicles.index') }}" class="mt-4 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 transition">
                        Jelajahi Katalog
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3">Kode Booking</th>
                                <th class="px-6 py-3">Kendaraan</th>
                                <th class="px-6 py-3">Periode Sewa</th>
                                <th class="px-6 py-3">Total Biaya</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($bookings as $booking)
                                @php
                                    $badgeClass = match ($booking->status) {
                                        \App\Enums\BookingStatus::AwaitingPayment => 'bg-amber-50 text-amber-700',
                                        \App\Enums\BookingStatus::Pending => 'bg-sky-50 text-sky-700',
                                        \App\Enums\BookingStatus::Confirmed => 'bg-indigo-50 text-indigo-700',
                                        \App\Enums\BookingStatus::Completed => 'bg-emerald-50 text-emerald-700',
                                        \App\Enums\BookingStatus::Cancelled => 'bg-rose-50 text-rose-700',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="font-mono text-xs font-bold text-slate-900">{{ $booking->booking_code }}</p>
                                        <p class="text-xs text-slate-400">{{ $booking->created_at->format('d M Y, H:i') }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-slate-900">{{ $booking->vehicle?->name ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">{{ $booking->vehicle?->category?->name ?? '-' }} &middot; {{ $booking->vehicle?->plate_number ?? '-' }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700">
                                        <p>{{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }}</p>
                                        <p class="text-xs text-slate-500">{{ $booking->total_days }} hari</p>
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-slate-900">
                                        Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                            {{ $booking->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('customer.bookings.show', $booking) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                                            Lihat Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="mt-6">
            {{ $bookings->links() }}
        </div>
    </div>
@endsection
