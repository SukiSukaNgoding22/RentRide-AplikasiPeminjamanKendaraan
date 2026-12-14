@extends('layouts.panel')

@section('title', 'Detail Pembayaran #'.$payment->id)

@section('content')
    @php
        $badgeClass = match ($payment->status) {
            \App\Enums\PaymentStatus::Pending => 'bg-amber-50 text-amber-700 border-amber-200',
            \App\Enums\PaymentStatus::Verified => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            \App\Enums\PaymentStatus::Rejected => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    @endphp

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.payments.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Kembali ke daftar pembayaran</a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold text-slate-900">
                        Pembayaran <span class="font-mono">{{ $payment->booking?->booking_code ?? '#'.$payment->id }}</span>
                    </h1>
                    <span class="inline-flex rounded-full border px-3 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                        {{ $payment->status->label() }}
                    </span>
                </div>
            </div>

            @if ($payment->booking)
                <a href="{{ route('admin.bookings.show', $payment->booking) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                    Lihat Detail Booking
                </a>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <h2 class="text-base font-bold text-slate-900">Bukti Transfer Bank</h2>
                        @if ($payment->proof_path)
                            <a href="{{ route('payments.proof', $payment) }}" target="_blank" rel="noopener" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                Buka di Tab Baru &rarr;
                            </a>
                        @endif
                    </div>

                    @if (! $payment->proof_path)
                        <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
                            File bukti pembayaran tidak tersedia.
                        </div>
                    @elseif ($isPdf)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-6 text-center">
                            <p class="text-sm font-medium text-slate-800">Bukti pembayaran berformat PDF.</p>
                            <a href="{{ route('payments.proof', $payment) }}" target="_blank" rel="noopener" class="mt-3 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 transition">
                                Buka / Unduh Dokumen PDF
                            </a>
                        </div>
                    @else
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <img src="{{ route('payments.proof', $payment) }}" alt="Bukti pembayaran {{ $payment->booking?->booking_code }}" class="max-h-[540px] mx-auto rounded-lg object-contain">
                        </div>
                    @endif
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900">Informasi Pemesanan &amp; Customer</h2>
                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Customer</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $payment->booking?->user?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Email / Telepon</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $payment->booking?->user?->email ?? '-' }} &middot; {{ $payment->booking?->user?->phone ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Kendaraan</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $payment->booking?->vehicle?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Periode Sewa</dt>
                            <dd class="mt-0.5 text-slate-700">
                                @if ($payment->booking)
                                    {{ $payment->booking->start_date->format('d M Y') }} – {{ $payment->booking->end_date->format('d M Y') }} ({{ $payment->booking->total_days }} hari)
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Status Booking Saat Ini</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $payment->booking?->status?->label() ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Status Rental</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $payment->booking?->rental?->status?->label() ?? 'Belum dibuat' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-base font-bold text-slate-900">Rincian Pembayaran</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Metode</dt>
                            <dd class="font-medium text-slate-900 uppercase">{{ str_replace('_', ' ', $payment->payment_method) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Tanggal Unggah</dt>
                            <dd class="font-medium text-slate-900">{{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between pt-3 border-t border-slate-200">
                            <dt class="font-bold text-slate-900">Nominal</dt>
                            <dd class="text-lg font-extrabold text-indigo-600">
                                Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                            </dd>
                        </div>
                    </dl>

                    @if ($payment->verified_at)
                        <div class="mt-5 pt-4 border-t border-slate-100 text-xs text-slate-600 space-y-1">
                            <p>Diproses oleh: <strong class="text-slate-800">{{ $payment->verifier?->name ?? '-' }}</strong></p>
                            <p>Waktu: {{ $payment->verified_at->format('d M Y, H:i') }}</p>
                            @if ($payment->rejection_reason)
                                <div class="mt-2 rounded-lg border border-rose-200 bg-rose-50 p-3 text-rose-800">
                                    <p class="font-semibold">Alasan Penolakan:</p>
                                    <p class="mt-0.5 whitespace-pre-line">{{ $payment->rejection_reason }}</p>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                @if ($payment->status === \App\Enums\PaymentStatus::Pending)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-5">
                        <h2 class="text-base font-bold text-slate-900">Tindakan Verifikasi</h2>

                        <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" onsubmit="return confirm('Verifikasi pembayaran ini? Pemesanan akan terkonfirmasi dan jadwal rental akan dibuat.');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition cursor-pointer">
                                Verifikasi &amp; Konfirmasi Booking
                            </button>
                        </form>

                        <hr class="border-slate-200">

                        <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="space-y-3">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="rejection_reason" class="block text-sm font-medium text-slate-700">Tolak Pembayaran (Alasan Wajib)</label>
                                <textarea
                                    id="rejection_reason"
                                    name="rejection_reason"
                                    rows="3"
                                    required
                                    placeholder="Contoh: Nominal transfer tidak sesuai atau gambar buram tidak terbaca."
                                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/20"
                                >{{ old('rejection_reason') }}</textarea>
                                @error('rejection_reason')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="w-full rounded-lg border border-rose-300 bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                Tolak Pembayaran
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
