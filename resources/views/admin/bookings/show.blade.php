@extends('layouts.panel')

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
        $canCancel = ! in_array($booking->status, [\App\Enums\BookingStatus::Completed, \App\Enums\BookingStatus::Cancelled], true)
            && (! $booking->rental || $booking->rental->status === \App\Enums\RentalStatus::Scheduled);
    @endphp

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.bookings.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Kembali ke daftar pemesanan</a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold font-mono text-slate-900">{{ $booking->booking_code }}</h1>
                    <span class="inline-flex rounded-full border px-3 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                        {{ $booking->status->label() }}
                    </span>
                </div>
            </div>

            @if ($canCancel)
                <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" onsubmit="return confirm('Yakin ingin membatalkan pemesanan ini?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                        Batalkan Pemesanan
                    </button>
                </form>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900">Informasi Customer</h2>
                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Nama</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->user?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Email</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $booking->user?->email ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Telepon</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $booking->user?->phone ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Alamat</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $booking->user?->address ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900">Kendaraan &amp; Periode Sewa</h2>
                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Kendaraan</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->vehicle?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Nomor Plat</dt>
                            <dd class="mt-0.5 font-mono font-semibold text-slate-900">{{ $booking->vehicle?->plate_number ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Tanggal Mulai</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->start_date->format('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Tanggal Selesai</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $booking->end_date->format('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Batas Waktu Pembayaran</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $booking->expires_at?->format('d M Y, H:i') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Status Rental</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $booking->rental?->status->label() ?? 'Belum dibuat' }}</dd>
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
                    <h2 class="text-base font-bold text-slate-900">Riwayat Pembayaran</h2>
                    @if ($booking->payments->isEmpty())
                        <p class="mt-3 text-sm text-slate-500">Customer belum mengunggah bukti pembayaran.</p>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($booking->payments->sortByDesc('id') as $payment)
                                @php
                                    $payBadge = match ($payment->status) {
                                        \App\Enums\PaymentStatus::Pending => 'bg-amber-50 text-amber-700',
                                        \App\Enums\PaymentStatus::Verified => 'bg-emerald-50 text-emerald-700',
                                        \App\Enums\PaymentStatus::Rejected => 'bg-rose-50 text-rose-700',
                                    };
                                @endphp
                                <div class="rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                                    <div>
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $payBadge }}">
                                            {{ $payment->status->label() }}
                                        </span>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Diunggah {{ $payment->paid_at?->format('d M Y, H:i') ?? $payment->created_at->format('d M Y, H:i') }}
                                            @if ($payment->verifier)
                                                &middot; Diproses oleh {{ $payment->verifier->name }}
                                            @endif
                                        </p>
                                        @if ($payment->rejection_reason)
                                            <p class="mt-1 text-xs text-rose-700">Alasan: {{ $payment->rejection_reason }}</p>
                                        @endif
                                    </div>
                                    <a href="{{ route('admin.payments.show', $payment) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        Periksa Pembayaran
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900">Ringkasan Biaya</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Harga / Hari (Snapshot)</dt>
                            <dd class="font-medium text-slate-900">Rp {{ number_format((float) $booking->price_per_day, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Durasi</dt>
                            <dd class="font-medium text-slate-900">{{ $booking->total_days }} hari</dd>
                        </div>
                        <div class="flex justify-between pt-3 border-t border-slate-200">
                            <dt class="font-bold text-slate-900">Total Biaya</dt>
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
