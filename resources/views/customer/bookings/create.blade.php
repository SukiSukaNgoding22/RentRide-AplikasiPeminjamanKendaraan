@extends('layouts.app')

@section('title', 'Pesan '.$vehicle->name)

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="mb-6">
            <a href="{{ route('vehicles.show', $vehicle) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Kembali ke detail kendaraan</a>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">Form Pemesanan Kendaraan</h1>
            <p class="mt-1 text-sm text-slate-600">Lengkapi tanggal penyewaan dan konfirmasi pesanan Anda.</p>
        </div>

        @error('vehicle')
            <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $message }}
            </div>
        @enderror

        @error('booking')
            <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $message }}
            </div>
        @enderror

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
                    <form method="POST" action="{{ route('customer.bookings.store', $vehicle) }}" class="space-y-5">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label for="start_date" class="block text-sm font-medium text-slate-700">Tanggal Mulai Sewa</label>
                                <input
                                    id="start_date"
                                    name="start_date"
                                    type="date"
                                    min="{{ date('Y-m-d') }}"
                                    value="{{ old('start_date', $defaultStartDate) }}"
                                    required
                                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                >
                                @error('start_date')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="end_date" class="block text-sm font-medium text-slate-700">Tanggal Selesai Sewa</label>
                                <input
                                    id="end_date"
                                    name="end_date"
                                    type="date"
                                    min="{{ date('Y-m-d', strtotime('+1 day')) }}"
                                    value="{{ old('end_date', $defaultEndDate) }}"
                                    required
                                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                >
                                @error('end_date')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="notes" class="block text-sm font-medium text-slate-700">
                                Catatan Tambahan <span class="text-slate-400 font-normal">(opsional)</span>
                            </label>
                            <textarea
                                id="notes"
                                name="notes"
                                rows="3"
                                placeholder="Contoh: Rencana pengambilan pukul 09.00 WIB, butuh 2 helm, dll."
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                            >{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 space-y-1.5">
                            <p class="font-semibold text-slate-800">Ketentuan Pemesanan:</p>
                            <ul class="list-disc pl-4 space-y-1">
                                <li>Durasi dihitung per hari (1 hari = 24 jam sejak serah terima kendaraan).</li>
                                <li>Jadwal kendaraan dikunci setelah booking dibuat; selesaikan pembayaran sebelum batas waktu berakhir agar booking tidak otomatis dibatalkan.</li>
                                <li>Siapkan identitas asli (KTP &amp; SIM aktif) saat pengambilan kendaraan.</li>
                            </ul>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <a href="{{ route('vehicles.show', $vehicle) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                                Batal
                            </a>
                            <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                                Konfirmasi Pemesanan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sticky top-24">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Ringkasan Kendaraan</h2>

                    <div class="mt-4">
                        @if ($vehicle->thumbnail_url)
                            <img src="{{ $vehicle->thumbnail_url }}" alt="{{ $vehicle->name }}" class="w-full aspect-[16/10] object-cover rounded-xl border border-slate-200">
                        @else
                            <div class="w-full aspect-[16/10] rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-xs text-slate-400">
                                {{ $vehicle->brand }} &middot; {{ $vehicle->category?->name }}
                            </div>
                        @endif
                    </div>

                    <div class="mt-4">
                        <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                            {{ $vehicle->category?->name ?? '-' }}
                        </span>
                        <h3 class="mt-2 text-lg font-bold text-slate-900">{{ $vehicle->name }}</h3>
                        <p class="text-xs text-slate-500">
                            {{ $vehicle->brand }} &middot; {{ $vehicle->type }} &middot; {{ $vehicle->production_year }} &middot; <span class="capitalize">{{ $vehicle->transmission }}</span>
                        </p>
                    </div>

                    <dl class="mt-5 pt-5 border-t border-slate-200 space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Harga / Hari</dt>
                            <dd class="font-semibold text-slate-900">Rp {{ number_format((float) $vehicle->price_per_day, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Estimasi Durasi</dt>
                            <dd id="estimate-days" class="font-semibold text-slate-900">1 hari</dd>
                        </div>
                        <div class="flex justify-between pt-2.5 border-t border-slate-100">
                            <dt class="font-semibold text-slate-900">Estimasi Total</dt>
                            <dd id="estimate-total" class="text-lg font-extrabold text-indigo-600">
                                Rp {{ number_format((float) $vehicle->price_per_day, 0, ',', '.') }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const startInput = document.getElementById('start_date');
            const endInput = document.getElementById('end_date');
            const daysEl = document.getElementById('estimate-days');
            const totalEl = document.getElementById('estimate-total');
            const pricePerDay = {{ (float) $vehicle->price_per_day }};

            function formatRupiah(amount) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(amount));
            }

            function updateEstimate() {
                if (!startInput?.value || !endInput?.value) return;
                const start = new Date(startInput.value + 'T00:00:00');
                const end = new Date(endInput.value + 'T00:00:00');
                const diffDays = Math.round((end - start) / (1000 * 60 * 60 * 24));

                if (diffDays > 0) {
                    daysEl.textContent = diffDays + ' hari';
                    totalEl.textContent = formatRupiah(diffDays * pricePerDay);
                } else {
                    daysEl.textContent = '-';
                    totalEl.textContent = '-';
                }
            }

            startInput?.addEventListener('change', updateEstimate);
            endInput?.addEventListener('change', updateEstimate);
            updateEstimate();
        });
    </script>
@endsection
