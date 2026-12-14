@extends('layouts.panel')

@section('title', 'Edit Kendaraan')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div>
            <a href="{{ route('admin.vehicles.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">&larr; Kembali ke daftar kendaraan</a>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-bold text-slate-900">Edit Kendaraan: {{ $vehicle->name }}</h1>
                @if ($vehicle->status !== \App\Enums\VehicleStatus::Inactive)
                    <a href="{{ route('vehicles.show', $vehicle) }}" class="text-sm font-medium text-slate-600 hover:text-indigo-600">
                        Lihat di Katalog &rarr;
                    </a>
                @endif
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
            <form method="POST" action="{{ route('admin.vehicles.update', $vehicle) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                @include('admin.vehicles._form', ['vehicle' => $vehicle])

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                    <a href="{{ route('admin.vehicles.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
            <h2 class="text-lg font-bold text-slate-900">Galeri Foto Kendaraan</h2>
            <p class="mt-1 text-sm text-slate-600">Pilih salah satu foto sebagai foto utama untuk ditampilkan di katalog.</p>

            @if ($vehicle->images->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
                    Belum ada foto yang diunggah untuk kendaraan ini. Unggah foto melalui formulir di atas.
                </div>
            @else
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    @foreach ($vehicle->images as $image)
                        <div class="rounded-xl border {{ $image->is_primary ? 'border-indigo-500 ring-2 ring-indigo-500/20' : 'border-slate-200' }} overflow-hidden bg-slate-50 flex flex-col">
                            <div class="relative aspect-[4/3] bg-slate-100">
                                <img src="{{ $image->url }}" alt="{{ $vehicle->name }}" class="h-full w-full object-cover">
                                @if ($image->is_primary)
                                    <span class="absolute top-2 left-2 rounded-full bg-indigo-600 px-2.5 py-0.5 text-xs font-semibold text-white shadow-xs">
                                        Foto Utama
                                    </span>
                                @endif
                            </div>
                            <div class="p-3 flex items-center justify-between gap-2 bg-white">
                                @if (! $image->is_primary)
                                    <form method="POST" action="{{ route('admin.vehicles.images.primary', [$vehicle, $image]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 cursor-pointer">
                                            Jadikan Utama
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs font-medium text-slate-400">Aktif</span>
                                @endif

                                <form method="POST" action="{{ route('admin.vehicles.images.destroy', [$vehicle, $image]) }}" onsubmit="return confirm('Hapus foto ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
