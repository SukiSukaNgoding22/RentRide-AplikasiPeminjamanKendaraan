@extends('layouts.panel')

@section('title', 'Laporan Penyewaan & Pendapatan')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Laporan Penyewaan &amp; Pendapatan</h1>
            <p class="mt-1 text-sm text-slate-600">Ringkasan transaksi, pendapatan terverifikasi, dan kendaraan yang paling sering disewa berdasarkan periode.</p>
        </div>

        <form method="GET" action="{{ route('admin.reports.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="start_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal Mulai</label>
                    <input
                        id="start_date"
                        type="date"
                        name="start_date"
                        value="{{ $startDate }}"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    >
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal Akhir</label>
                    <input
                        id="end_date"
                        type="date"
                        name="end_date"
                        value="{{ $endDate }}"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    >
                    @error('end_date')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 transition cursor-pointer">
                        Tampilkan Laporan
                    </button>
                    <a href="{{ route('admin.reports.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 transition">
                        Bulan Ini
                    </a>
                </div>
            </div>
        </form>

        {{-- Ringkasan Periode --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pendapatan Periode</p>
                <p class="mt-2 text-2xl font-extrabold text-emerald-600">
                    Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Sewa: Rp {{ number_format($summary['payment_revenue'], 0, ',', '.') }} &middot;
                    Biaya Tambahan: Rp {{ number_format($summary['charge_revenue'], 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pemesanan</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $summary['total_bookings'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Terkonfirmasi: {{ $summary['confirmed_bookings'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Penyewaan Selesai</p>
                <p class="mt-2 text-2xl font-extrabold text-indigo-600">{{ $summary['completed_bookings'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Unit sudah kembali</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dibatalkan</p>
                <p class="mt-2 text-2xl font-extrabold text-rose-600">{{ $summary['cancelled_bookings'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Termasuk kedaluwarsa</p>
            </div>
        </div>

        {{-- Kendaraan Paling Sering Disewa --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Kendaraan Paling Sering Disewa</h2>
                <p class="text-xs text-slate-500">Periode {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }} (tidak termasuk booking dibatalkan)</p>
            </div>
            @if ($topVehicles->isEmpty())
                <div class="px-6 py-10 text-center text-sm text-slate-500">
                    Belum ada transaksi pada periode ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3">Kendaraan</th>
                                <th class="px-6 py-3">Kategori</th>
                                <th class="px-6 py-3">Jumlah Disewa</th>
                                <th class="px-6 py-3">Total Hari</th>
                                <th class="px-6 py-3 text-right">Nilai Booking</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($topVehicles as $item)
                                <tr>
                                    <td class="px-6 py-3.5">
                                        <p class="font-semibold text-slate-900">{{ $item->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $item->brand }} &middot; <span class="font-mono">{{ $item->plate_number }}</span></p>
                                    </td>
                                    <td class="px-6 py-3.5 text-slate-700">{{ $item->category_name ?? '-' }}</td>
                                    <td class="px-6 py-3.5 font-semibold text-indigo-600">{{ $item->rental_count }}x</td>
                                    <td class="px-6 py-3.5 text-slate-700">{{ $item->total_days }} hari</td>
                                    <td class="px-6 py-3.5 text-right font-semibold text-slate-900">
                                        Rp {{ number_format((float) $item->gross_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Daftar Transaksi Periode --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Daftar Transaksi Berdasarkan Periode</h2>
            </div>
            @if ($transactions->isEmpty())
                <div class="px-6 py-10 text-center text-sm text-slate-500">
                    Tidak ada transaksi pada rentang tanggal yang dipilih.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3">Kode Booking</th>
                                <th class="px-6 py-3">Customer</th>
                                <th class="px-6 py-3">Kendaraan</th>
                                <th class="px-6 py-3">Tanggal Transaksi</th>
                                <th class="px-6 py-3">Total Sewa</th>
                                <th class="px-6 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($transactions as $booking)
                                <tr>
                                    <td class="px-6 py-3.5 font-mono text-xs font-bold">
                                        <a href="{{ route('admin.bookings.show', $booking) }}" class="text-indigo-600 hover:underline">
                                            {{ $booking->booking_code }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-3.5 text-slate-800">{{ $booking->user?->name ?? '-' }}</td>
                                    <td class="px-6 py-3.5 text-slate-700">{{ $booking->vehicle?->name ?? '-' }}</td>
                                    <td class="px-6 py-3.5 text-slate-600 whitespace-nowrap">{{ $booking->created_at->format('d M Y, H:i') }}</td>
                                    <td class="px-6 py-3.5 font-semibold text-slate-900 whitespace-nowrap">
                                        Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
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

        <div>
            {{ $transactions->links() }}
        </div>
    </div>
@endsection
