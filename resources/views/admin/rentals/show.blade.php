@extends('layouts.panel')

@section('title', 'Detail Penyewaan '.($rental->booking?->booking_code ?? '#'.$rental->id))

@section('content')
    @php
        $badgeClass = match ($rental->status) {
            \App\Enums\RentalStatus::Scheduled => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            \App\Enums\RentalStatus::Ongoing => 'bg-amber-50 text-amber-700 border-amber-200',
            \App\Enums\RentalStatus::Returned => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        };
        $chargeTypeLabels = [
            'late_fee' => 'Denda Keterlambatan',
            'damage_fee' => 'Biaya Kerusakan',
            'fuel_fee' => 'Biaya Bahan Bakar',
            'other' => 'Biaya Lainnya',
        ];
    @endphp

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.rentals.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Kembali ke daftar penyewaan</a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold text-slate-900">
                        Penyewaan <span class="font-mono">{{ $rental->booking?->booking_code ?? '#'.$rental->id }}</span>
                    </h1>
                    <span class="inline-flex rounded-full border px-3 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                        {{ $rental->status->label() }}
                    </span>
                </div>
            </div>

            @if ($rental->booking)
                <a href="{{ route('admin.bookings.show', $rental->booking) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                    Lihat Detail Booking
                </a>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Ringkasan Transaksi Rental</h2>
            <dl class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Customer</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $rental->booking?->user?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Kendaraan</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $rental->booking?->vehicle?->name ?? '-' }} ({{ $rental->booking?->vehicle?->plate_number ?? '-' }})</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Identitas Penyewa</dt>
                    <dd class="mt-0.5">{{ $rental->identity_verified ? 'Terverifikasi' : 'Belum Diverifikasi' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Petugas Serah Terima</dt>
                    <dd class="mt-0.5 text-slate-800">{{ $rental->pickupStaff?->name ?? '-' }} ({{ $rental->pickup_at?->format('d M Y, H:i') ?? '-' }})</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Target Pengembalian</dt>
                    <dd class="mt-0.5 text-slate-800">{{ $rental->expected_return_at?->format('d M Y, H:i') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Petugas Pengembalian</dt>
                    <dd class="mt-0.5 text-slate-800">{{ $rental->returnStaff?->name ?? '-' }} ({{ $rental->actual_return_at?->format('d M Y, H:i') ?? '-' }})</dd>
                </div>
            </dl>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach ([
                ['title' => 'Inspeksi Sebelum Sewa (Pre-Rental)', 'inspection' => $rental->preRentalInspection],
                ['title' => 'Inspeksi Sesudah Sewa (Post-Rental)', 'inspection' => $rental->postRentalInspection],
            ] as $block)
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-3">
                    <h2 class="text-base font-bold text-slate-900">{{ $block['title'] }}</h2>
                    @if (! $block['inspection'])
                        <p class="text-sm text-slate-500">Belum ada catatan inspeksi.</p>
                    @else
                        @php $insp = $block['inspection']; @endphp
                        <p class="text-xs text-slate-500">Petugas: {{ $insp->staff?->name ?? '-' }} &middot; {{ $insp->inspected_at?->format('d M Y, H:i') }}</p>
                        <dl class="space-y-2 text-sm">
                            <div>
                                <dt class="text-xs text-slate-500">Kondisi Fisik</dt>
                                <dd class="text-slate-800 whitespace-pre-line">{{ $insp->physical_condition }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Bahan Bakar &amp; Kelengkapan</dt>
                                <dd class="text-slate-700">{{ $insp->fuel_level }} &middot; {{ $insp->accessories ?: '-' }}</dd>
                            </div>
                            @if ($insp->damage_notes)
                                <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                                    <strong>Catatan Kerusakan:</strong> {{ $insp->damage_notes }}
                                </div>
                            @endif
                        </dl>
                        @if ($insp->images->isNotEmpty())
                            <div class="grid grid-cols-3 gap-2 pt-2">
                                @foreach ($insp->images as $img)
                                    <a href="{{ $img->url }}" target="_blank" rel="noopener" class="aspect-[4/3] rounded-lg overflow-hidden border border-slate-200 block">
                                        <img src="{{ $img->url }}" alt="Foto inspeksi" class="h-full w-full object-cover">
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">Biaya Tambahan</h2>
            @if ($rental->additionalCharges->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Tidak ada biaya tambahan pada penyewaan ini.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">Jenis</th>
                                <th class="px-4 py-2.5">Keterangan</th>
                                <th class="px-4 py-2.5">Petugas</th>
                                <th class="px-4 py-2.5">Nominal</th>
                                <th class="px-4 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($rental->additionalCharges as $charge)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $chargeTypeLabels[$charge->charge_type] ?? $charge->charge_type }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $charge->description }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $charge->staff?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-900">Rp {{ number_format((float) $charge->amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">
                                        @if ($charge->is_paid)
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Lunas</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Belum Lunas</span>
                                        @endif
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
