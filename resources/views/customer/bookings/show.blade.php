@extends('layouts.app')

@section('title', 'Detail Pemesanan '.$booking->booking_code)

@section('content')
    @php
        $badgeClass = match ($booking->status) {
            \App\Enums\BookingStatus::AwaitingPayment => 'bg-amber-50 text-amber-700 border-amber-200',
            \App\Enums\BookingStatus::Pending => 'bg-sky-50 text-sky-700 border-sky-200',
            \App\Enums\BookingStatus::Confirmed => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            \App\Enums\BookingStatus::Completed => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            \App\Enums\BookingStatus::Cancelled => 'bg-rose-50 text-rose-700 border-rose-200',
        };
        $canCancel = in_array($booking->status, [\App\Enums\BookingStatus::AwaitingPayment, \App\Enums\BookingStatus::Pending], true);
    @endphp

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('customer.bookings.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Kembali ke riwayat pemesanan</a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold font-mono text-slate-900">{{ $booking->booking_code }}</h1>
                    <span class="inline-flex rounded-full border px-3 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                        {{ $booking->status->label() }}
                    </span>
                </div>
            </div>

            @if ($canCancel)
                <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}" onsubmit="return confirm('Yakin ingin membatalkan pemesanan ini?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                        Batalkan Pemesanan
                    </button>
                </form>
            @endif
        </div>

        @if ($booking->status === \App\Enums\BookingStatus::AwaitingPayment && $booking->expires_at)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-semibold">Menunggu Pembayaran</p>
                <p class="mt-1">
                    Selesaikan transfer bank sebelum <strong>{{ $booking->expires_at->format('d M Y, H:i') }} WIB</strong>
                    agar jadwal kendaraan tidak dibatalkan secara otomatis.
                </p>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900">Detail Kendaraan &amp; Jadwal</h2>

                    <div class="mt-4 flex flex-col sm:flex-row gap-4 pb-5 border-b border-slate-100">
                        @if ($booking->vehicle?->thumbnail_url)
                            <img src="{{ $booking->vehicle->thumbnail_url }}" alt="{{ $booking->vehicle->name }}" class="h-24 w-36 rounded-xl object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="h-24 w-36 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-xs text-slate-400 shrink-0">
                                {{ $booking->vehicle?->brand ?? 'Kendaraan' }}
                            </div>
                        @endif
                        <div>
                            <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                                {{ $booking->vehicle?->category?->name ?? '-' }}
                            </span>
                            <h3 class="mt-1 text-lg font-bold text-slate-900">{{ $booking->vehicle?->name ?? '-' }}</h3>
                            <p class="text-xs text-slate-500">
                                {{ $booking->vehicle?->brand }} &middot; {{ $booking->vehicle?->plate_number }} &middot; <span class="capitalize">{{ $booking->vehicle?->transmission }}</span>
                            </p>
                        </div>
                    </div>

                    <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Tanggal Mulai</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->start_date->format('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Tanggal Selesai</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->end_date->format('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Durasi Sewa</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->total_days }} hari</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Dibuat Pada</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->created_at->format('d M Y, H:i') }}</dd>
                        </div>
                        @if ($booking->notes)
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-slate-500">Catatan Customer</dt>
                                <dd class="mt-0.5 text-slate-700 whitespace-pre-line">{{ $booking->notes }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900">Informasi Pembayaran (Transfer Bank Manual)</h2>
                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                            <dt class="text-xs text-slate-500">Bank</dt>
                            <dd class="mt-0.5 font-bold text-slate-900">{{ $bankInfo['bank_name'] }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                            <dt class="text-xs text-slate-500">No. Rekening</dt>
                            <dd class="mt-0.5 font-mono font-bold text-slate-900">{{ $bankInfo['bank_account_number'] }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                            <dt class="text-xs text-slate-500">Atas Nama</dt>
                            <dd class="mt-0.5 font-bold text-slate-900">{{ $bankInfo['bank_account_holder'] }}</dd>
                        </div>
                    </dl>
                    <p class="mt-4 text-xs text-slate-500">
                        Formulir unggah bukti transfer dan verifikasi pembayaran admin akan diaktifkan pada <strong>Phase 5 — Payment System</strong>.
                    </p>
                </div>
            </div>

            <div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900">Rincian Biaya</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Harga Sewa / Hari</dt>
                            <dd class="font-medium text-slate-900">Rp {{ number_format((float) $booking->price_per_day, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Durasi</dt>
                            <dd class="font-medium text-slate-900">{{ $booking->total_days }} hari</dd>
                        </div>
                        <div class="flex justify-between pt-3 border-t border-slate-200">
                            <dt class="font-bold text-slate-900">Total Pembayaran</dt>
                            <dd class="text-lg font-extrabold text-indigo-600">
                                Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
