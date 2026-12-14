@extends('layouts.panel')

@section('title', 'Verifikasi Pembayaran')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Verifikasi Pembayaran</h1>
            <p class="mt-1 text-sm text-slate-600">Periksa bukti transfer bank dari customer, verifikasi, atau tolak dengan alasan.</p>
        </div>

        <form method="GET" action="{{ route('admin.payments.index') }}" class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input
                    type="text"
                    name="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari kode booking, customer, kendaraan..."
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
                    <a href="{{ route('admin.payments.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50 transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            @if ($payments->isEmpty())
                <div class="px-6 py-12 text-center text-sm text-slate-500">
                    Belum ada data pembayaran yang sesuai filter.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-3">Kode Booking</th>
                                <th class="px-6 py-3">Customer</th>
                                <th class="px-6 py-3">Nominal</th>
                                <th class="px-6 py-3">Tanggal Unggah</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($payments as $payment)
                                @php
                                    $badgeClass = match ($payment->status) {
                                        \App\Enums\PaymentStatus::Pending => 'bg-amber-50 text-amber-700',
                                        \App\Enums\PaymentStatus::Verified => 'bg-emerald-50 text-emerald-700',
                                        \App\Enums\PaymentStatus::Rejected => 'bg-rose-50 text-rose-700',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="font-mono text-xs font-bold text-slate-900">{{ $payment->booking?->booking_code ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">{{ $payment->booking?->vehicle?->name ?? '-' }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-slate-900">{{ $payment->booking?->user?->name ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">{{ $payment->booking?->user?->email ?? '-' }}</p>
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-slate-900 whitespace-nowrap">
                                        Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 whitespace-nowrap">
                                        {{ $payment->paid_at?->format('d M Y, H:i') ?? $payment->created_at->format('d M Y, H:i') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                                            {{ $payment->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <a href="{{ route('admin.payments.show', $payment) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                            Periksa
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
            {{ $payments->links() }}
        </div>
    </div>
@endsection
