@extends('layouts.panel')

@section('title', 'Operasional Rental '.($rental->booking?->booking_code ?? '#'.$rental->id))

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
        <div>
            <a href="{{ route('staff.rentals.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Kembali ke jadwal penyewaan</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900">
                    Rental <span class="font-mono">{{ $rental->booking?->booking_code ?? '#'.$rental->id }}</span>
                </h1>
                <span class="inline-flex rounded-full border px-3 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                    {{ $rental->status->label() }}
                </span>
            </div>
        </div>

        {{-- Ringkasan Customer & Kendaraan --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-bold text-slate-900">Informasi Penyewa</h2>
                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Nama</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $rental->booking?->user?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Telepon</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $rental->booking?->user?->phone ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">No. Identitas (KTP/SIM)</dt>
                        <dd class="mt-0.5 font-mono text-slate-800">{{ $rental->booking?->user?->id_card_number ?: 'Belum tercatat' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Status Verifikasi Identitas</dt>
                        <dd class="mt-0.5">
                            @if ($rental->identity_verified)
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Terverifikasi</span>
                            @else
                                <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Belum Diverifikasi</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500">Alamat</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $rental->booking?->user?->address ?: '-' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="text-base font-bold text-slate-900">Kendaraan &amp; Waktu Penyewaan</h2>
                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Kendaraan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $rental->booking?->vehicle?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Nomor Plat</dt>
                        <dd class="mt-0.5 font-mono font-semibold text-slate-900">{{ $rental->booking?->vehicle?->plate_number ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Periode Booking</dt>
                        <dd class="mt-0.5 text-slate-700">
                            @if ($rental->booking)
                                {{ $rental->booking->start_date->format('d M Y') }} – {{ $rental->booking->end_date->format('d M Y') }} ({{ $rental->booking->total_days }} hari)
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Waktu Pengambilan</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $rental->pickup_at?->format('d M Y, H:i') ?? 'Belum diambil' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Target Pengembalian</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $rental->expected_return_at?->format('d M Y, H:i') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Waktu Kembali Aktual</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $rental->actual_return_at?->format('d M Y, H:i') ?? '-' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- FORM SERAH TERIMA + INSPEKSI PRA-SEWA (jika status = scheduled) --}}
        @if ($rental->status === \App\Enums\RentalStatus::Scheduled)
            <div class="rounded-2xl border border-indigo-200 bg-white p-6 sm:p-8 shadow-xs">
                <h2 class="text-lg font-bold text-slate-900">Proses Serah Terima &amp; Inspeksi Sebelum Sewa</h2>
                <p class="mt-1 text-sm text-slate-600">Pastikan identitas penyewa sudah sesuai dan kondisi kendaraan dicatat sebelum unit diserahkan.</p>

                <form method="POST" action="{{ route('staff.rentals.handover', $rental) }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                    @csrf

                    <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-4 space-y-3">
                        <label class="flex items-start gap-3 text-sm text-slate-800 cursor-pointer">
                            <input
                                type="checkbox"
                                name="identity_verified"
                                value="1"
                                @checked(old('identity_verified'))
                                required
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            >
                            <span>
                                <strong>Identitas &amp; persyaratan penyewa telah diperiksa</strong> (KTP asli dan SIM aktif sesuai data pemesan).
                            </span>
                        </label>
                        @error('identity_verified')
                            <p class="text-xs text-rose-600">{{ $message }}</p>
                        @enderror

                        <div>
                            <label for="id_card_number" class="block text-xs font-medium text-slate-700">Nomor KTP / SIM Penyewa (opsional untuk arsip)</label>
                            <input
                                id="id_card_number"
                                name="id_card_number"
                                type="text"
                                value="{{ old('id_card_number', $rental->booking?->user?->id_card_number) }}"
                                placeholder="Contoh: 3174xxxxxxxxxxxx"
                                class="mt-1 block w-full sm:max-w-md rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="physical_condition" class="block text-sm font-medium text-slate-700">Kondisi Fisik Kendaraan</label>
                            <textarea
                                id="physical_condition"
                                name="physical_condition"
                                rows="3"
                                required
                                placeholder="Contoh: Bodi mulus, lampu normal, ban baik, rem responsif."
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                            >{{ old('physical_condition') }}</textarea>
                            @error('physical_condition')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="fuel_level" class="block text-sm font-medium text-slate-700">Kondisi Bahan Bakar</label>
                                <select id="fuel_level" name="fuel_level" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                    @foreach (['Penuh (100%)', '3/4 Tangki (75%)', 'Setengah (50%)', '1/4 Tangki (25%)', 'Hampir Kosong (<25%)'] as $fuel)
                                        <option value="{{ $fuel }}" @selected(old('fuel_level') === $fuel)>{{ $fuel }}</option>
                                    @endforeach
                                </select>
                                @error('fuel_level')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="accessories" class="block text-sm font-medium text-slate-700">Kelengkapan Kendaraan</label>
                                <input
                                    id="accessories"
                                    name="accessories"
                                    type="text"
                                    value="{{ old('accessories') }}"
                                    placeholder="Contoh: STNK asli, kunci utama, 2 helm SNI, dongkrak"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="damage_notes" class="block text-sm font-medium text-slate-700">Catatan Kerusakan Awal <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <textarea
                                id="damage_notes"
                                name="damage_notes"
                                rows="2"
                                placeholder="Catat goresan/lecet yang sudah ada sebelum disewakan (jika ada)."
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                            >{{ old('damage_notes') }}</textarea>
                        </div>

                        <div>
                            <label for="notes" class="block text-sm font-medium text-slate-700">Catatan Serah Terima <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <textarea
                                id="notes"
                                name="notes"
                                rows="2"
                                placeholder="Catatan tambahan serah terima..."
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                            >{{ old('notes') }}</textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="images" class="block text-sm font-medium text-slate-700">Foto Kondisi Sebelum Sewa <span class="text-slate-400 font-normal">(opsional, maks. 6 foto, 2 MB/foto)</span></label>
                            <input
                                id="images"
                                name="images[]"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                            >
                            @error('images')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                            @error('images.*')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                            Konfirmasi Serah Terima Kendaraan
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- FORM PENGEMBALIAN + INSPEKSI PASCA-SEWA (jika status = ongoing) --}}
        @if ($rental->status === \App\Enums\RentalStatus::Ongoing)
            <div class="rounded-2xl border border-amber-200 bg-white p-6 sm:p-8 shadow-xs">
                <h2 class="text-lg font-bold text-slate-900">Proses Pengembalian &amp; Inspeksi Sesudah Sewa</h2>
                <p class="mt-1 text-sm text-slate-600">Periksa kembali kondisi kendaraan dan bahan bakar setelah dikembalikan penyewa.</p>

                @if ($lateFeeEstimate && $lateFeeEstimate['is_late'])
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                        <p class="font-bold">Terdeteksi Keterlambatan Pengembalian!</p>
                        <p class="mt-1 text-xs">
                            Terlambat <strong>{{ $lateFeeEstimate['late_minutes'] }} menit</strong> (toleransi {{ $lateFeeEstimate['grace_minutes'] }} menit &rarr;
                            terhitung <strong>{{ $lateFeeEstimate['billable_hours'] }} jam</strong> x Rp {{ number_format($lateFeeEstimate['rate_per_hour'], 0, ',', '.') }} =
                            <strong>Rp {{ number_format($lateFeeEstimate['suggested_fee'], 0, ',', '.') }}</strong>).
                            Anda dapat langsung mencatatnya di bagian Biaya Tambahan di bawah.
                        </p>
                    </div>
                @endif

                <form method="POST" action="{{ route('staff.rentals.return', $rental) }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="return_physical_condition" class="block text-sm font-medium text-slate-700">Kondisi Fisik Setelah Kembali</label>
                            <textarea
                                id="return_physical_condition"
                                name="physical_condition"
                                rows="3"
                                required
                                placeholder="Contoh: Bodi utuh sesuai kondisi awal, tidak ada kerusakan baru."
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                            >{{ old('physical_condition') }}</textarea>
                            @error('physical_condition')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="return_fuel_level" class="block text-sm font-medium text-slate-700">Kondisi Bahan Bakar</label>
                                <select id="return_fuel_level" name="fuel_level" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                    @foreach (['Penuh (100%)', '3/4 Tangki (75%)', 'Setengah (50%)', '1/4 Tangki (25%)', 'Hampir Kosong (<25%)'] as $fuel)
                                        <option value="{{ $fuel }}" @selected(old('fuel_level') === $fuel)>{{ $fuel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="return_accessories" class="block text-sm font-medium text-slate-700">Kelengkapan Kembali</label>
                                <input
                                    id="return_accessories"
                                    name="accessories"
                                    type="text"
                                    value="{{ old('accessories') }}"
                                    placeholder="Contoh: STNK, kunci, 2 helm lengkap"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="return_damage_notes" class="block text-sm font-medium text-slate-700">Catatan Kerusakan Baru <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <textarea
                                id="return_damage_notes"
                                name="damage_notes"
                                rows="2"
                                placeholder="Isi bila ditemukan kerusakan atau kekurangan baru."
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                            >{{ old('damage_notes') }}</textarea>
                        </div>

                        <div>
                            <label for="return_notes" class="block text-sm font-medium text-slate-700">Catatan Pengembalian <span class="text-slate-400 font-normal">(opsional)</span></label>
                            <textarea
                                id="return_notes"
                                name="notes"
                                rows="2"
                                class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                            >{{ old('notes') }}</textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="return_images" class="block text-sm font-medium text-slate-700">Foto Kondisi Setelah Kembali <span class="text-slate-400 font-normal">(opsional, maks. 6 foto)</span></label>
                            <input
                                id="return_images"
                                name="images[]"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp"
                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                            >
                        </div>
                    </div>

                    {{-- Opsional: Catat Biaya Tambahan Langsung Saat Pengembalian --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-4">
                        <p class="text-sm font-bold text-slate-800">Biaya Tambahan Saat Pengembalian <span class="text-slate-500 font-normal">(opsional)</span></p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label for="charge_type" class="block text-xs font-medium text-slate-700">Jenis Biaya</label>
                                <select id="charge_type" name="charge_type" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="">-- Tidak Ada --</option>
                                    @foreach ($chargeTypeLabels as $val => $label)
                                        <option value="{{ $val }}" @selected(old('charge_type', ($lateFeeEstimate && $lateFeeEstimate['is_late']) ? 'late_fee' : '') === $val)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="charge_amount" class="block text-xs font-medium text-slate-700">Nominal (Rp)</label>
                                <input
                                    id="charge_amount"
                                    name="charge_amount"
                                    type="number"
                                    min="1000"
                                    step="1000"
                                    value="{{ old('charge_amount', ($lateFeeEstimate && $lateFeeEstimate['is_late']) ? (int) $lateFeeEstimate['suggested_fee'] : '') }}"
                                    placeholder="Contoh: 50000"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                                >
                                @error('charge_amount')
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="charge_payment_method" class="block text-xs font-medium text-slate-700">Metode Bayar (jika lunas)</label>
                                <select id="charge_payment_method" name="charge_payment_method" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="cash">Tunai (Cash)</option>
                                    <option value="bank_transfer">Transfer Bank</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="charge_description" class="block text-xs font-medium text-slate-700">Keterangan Biaya</label>
                                <input
                                    id="charge_description"
                                    name="charge_description"
                                    type="text"
                                    value="{{ old('charge_description', ($lateFeeEstimate && $lateFeeEstimate['is_late']) ? 'Keterlambatan pengembalian '.$lateFeeEstimate['billable_hours'].' jam' : '') }}"
                                    placeholder="Rincian biaya keterlambatan/kerusakan/BBM"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                                >
                            </div>
                            <div class="flex items-end pb-2">
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="charge_is_paid" value="1" @checked(old('charge_is_paid')) class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                    <span>Sudah dibayar lunas</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition cursor-pointer">
                            Selesaikan Pengembalian Kendaraan
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- HASIL INSPEKSI PRA & PASCA SEWA --}}
        @if ($rental->preRentalInspection || $rental->postRentalInspection)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @foreach ([
                    ['title' => 'Inspeksi Sebelum Sewa (Pre-Rental)', 'inspection' => $rental->preRentalInspection],
                    ['title' => 'Inspeksi Sesudah Sewa (Post-Rental)', 'inspection' => $rental->postRentalInspection],
                ] as $block)
                    @if ($block['inspection'])
                        @php $insp = $block['inspection']; @endphp
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">{{ $block['title'] }}</h2>
                                <p class="text-xs text-slate-500">
                                    Diperiksa oleh {{ $insp->staff?->name ?? '-' }} pada {{ $insp->inspected_at?->format('d M Y, H:i') }}
                                </p>
                            </div>
                            <dl class="space-y-3 text-sm">
                                <div>
                                    <dt class="text-xs text-slate-500">Kondisi Fisik</dt>
                                    <dd class="mt-0.5 text-slate-800 whitespace-pre-line">{{ $insp->physical_condition }}</dd>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <dt class="text-xs text-slate-500">Bahan Bakar</dt>
                                        <dd class="mt-0.5 font-medium text-slate-900">{{ $insp->fuel_level }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-slate-500">Kelengkapan</dt>
                                        <dd class="mt-0.5 text-slate-700">{{ $insp->accessories ?: '-' }}</dd>
                                    </div>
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
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        {{-- BIAYA TAMBAHAN --}}
        @if ($rental->status !== \App\Enums\RentalStatus::Scheduled)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs space-y-6">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Biaya Tambahan</h2>
                    <p class="mt-1 text-xs text-slate-500">Catat denda keterlambatan, biaya kerusakan, atau kekurangan bahan bakar beserta status pelunasannya.</p>
                </div>

                @if ($rental->additionalCharges->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Jenis</th>
                                    <th class="px-4 py-2.5">Keterangan</th>
                                    <th class="px-4 py-2.5">Nominal</th>
                                    <th class="px-4 py-2.5">Status</th>
                                    <th class="px-4 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($rental->additionalCharges as $charge)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $chargeTypeLabels[$charge->charge_type] ?? $charge->charge_type }}</td>
                                        <td class="px-4 py-3 text-slate-600">
                                            {{ $charge->description }}
                                            <p class="text-xs text-slate-400">Dicatat oleh {{ $charge->staff?->name ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">
                                            Rp {{ number_format((float) $charge->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($charge->is_paid)
                                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                                    Lunas ({{ strtoupper((string) $charge->payment_method) }})
                                                </span>
                                            @else
                                                <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                                    Belum Lunas
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            @if (! $charge->is_paid)
                                                <form method="POST" action="{{ route('staff.rentals.charges.paid', [$rental, $charge]) }}" class="inline-flex items-center gap-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="payment_method" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs">
                                                        <option value="cash">Cash</option>
                                                        <option value="bank_transfer">Transfer</option>
                                                    </select>
                                                    <button type="submit" class="rounded-md bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                                                        Tandai Lunas
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-slate-400">{{ $charge->paid_at?->format('d M Y, H:i') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <form method="POST" action="{{ route('staff.rentals.charges.store', $rental) }}" class="pt-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                    @csrf
                    <div>
                        <label for="new_charge_type" class="block text-xs font-medium text-slate-700">Jenis Biaya</label>
                        <select id="new_charge_type" name="charge_type" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($chargeTypeLabels as $val => $label)
                                <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="new_charge_amount" class="block text-xs font-medium text-slate-700">Nominal (Rp)</label>
                        <input id="new_charge_amount" name="amount" type="number" min="1000" step="1000" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="50000">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="new_charge_description" class="block text-xs font-medium text-slate-700">Keterangan</label>
                        <input id="new_charge_description" name="description" type="text" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Contoh: Spion kanan lecet / isi bensin 3 liter">
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-4">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_paid" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                            <span>Sudah lunas</span>
                        </label>
                        <select name="payment_method" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Transfer Bank</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">
                            + Tambah Biaya
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endsection
