@extends('layouts.panel')

@section('title', 'Jadwal & Operasional Penyewaan')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Jadwal &amp; Operasional Penyewaan</h1>
            <p class="mt-1 text-sm text-slate-600">Proses serah terima kendaraan, inspeksi kondisi, pengembalian, serta biaya tambahan.</p>
        </div>

        <form method="GET" action="{{ route('staff.rentals.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari kode booking, customer, kendaraan, plat..."
                    class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                >
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('staff.rentals.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            @if ($rentals->isEmpty())
                <div class="px-6 py-12 text-center text-sm text-slate-500">
                    Belum ada jadwal penyewaan yang sesuai filter.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3">Kode Booking</th>
                                <th class="px-6 py-3">Customer</th>
                                <th class="px-6 py-3">Kendaraan</th>
                                <th class="px-6 py-3">Jadwal Sewa</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($rentals as $rental)
                                @php
                                    $badgeClass = match ($rental->status) {
                                        \App\Enums\RentalStatus::Scheduled => 'bg-indigo-50 text-indigo-700',
                                        \App\Enums\RentalStatus::Ongoing => 'bg-amber-50 text-amber-700',
                                        \App\Enums\RentalStatus::Returned => 'bg-emerald-50 text-emerald-700',
                                    };
                                    $actionLabel = match ($rental->status) {
                                        \App\Enums\RentalStatus::Scheduled => 'Proses Serah Terima',
                                        \App\Enums\RentalStatus::Ongoing => 'Proses Pengembalian',
                                        \App\Enums\RentalStatus::Returned => 'Lihat Detail',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="font-mono text-xs font-bold text-slate-900">{{ $rental->booking?->booking_code ?? '-' }}</p>
                                        <p class="text-xs text-slate-400">
                                            {{ $rental->identity_verified ? 'Identitas Terverifikasi' : 'Belum Verifikasi Identitas' }}
                                        </p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-slate-900">{{ $rental->booking?->user?->name ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">{{ $rental->booking?->user?->phone ?? '-' }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-slate-900">{{ $rental->booking?->vehicle?->name ?? '-' }}</p>
                                        <p class="text-xs font-mono text-slate-500">{{ $rental->booking?->vehicle?->plate_number ?? '-' }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-slate-700 whitespace-nowrap">
                                        @if ($rental->booking)
                                            <p>{{ $rental->booking->start_date->format('d M Y') }} – {{ $rental->booking->end_date->format('d M Y') }}</p>
                                            <p class="text-xs text-slate-500">{{ $rental->booking->total_days }} hari</p>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                            {{ $rental->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('staff.rentals.show', $rental) }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 transition">
                                            {{ $actionLabel }}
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
            {{ $rentals->links() }}
        </div>
    </div>
@endsection
