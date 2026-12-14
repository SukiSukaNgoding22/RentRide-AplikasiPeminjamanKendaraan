@php
    $vehicle = $vehicle ?? null;
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
    <div>
        <label for="category_id" class="block text-sm font-medium text-slate-700">Kategori</label>
        <select
            id="category_id"
            name="category_id"
            required
            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
            <option value="">-- Pilih Kategori --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $vehicle?->category_id) == $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="status" class="block text-sm font-medium text-slate-700">Status Kendaraan</label>
        <select
            id="status"
            name="status"
            required
            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $vehicle?->status?->value ?? \App\Enums\VehicleStatus::Available->value) === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>
        @error('status')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="name" class="block text-sm font-medium text-slate-700">Nama Kendaraan</label>
        <input
            id="name"
            name="name"
            type="text"
            value="{{ old('name', $vehicle?->name) }}"
            required
            placeholder="Contoh: Toyota Avanza G"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
        @error('name')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="brand" class="block text-sm font-medium text-slate-700">Merek</label>
        <input
            id="brand"
            name="brand"
            type="text"
            value="{{ old('brand', $vehicle?->brand) }}"
            required
            placeholder="Contoh: Toyota, Honda, Yamaha"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
        @error('brand')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="type" class="block text-sm font-medium text-slate-700">Tipe Kendaraan</label>
        <input
            id="type"
            name="type"
            type="text"
            value="{{ old('type', $vehicle?->type) }}"
            required
            placeholder="Contoh: MPV, City Car, Skutik"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
        @error('type')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="plate_number" class="block text-sm font-medium text-slate-700">Nomor Plat</label>
        <input
            id="plate_number"
            name="plate_number"
            type="text"
            value="{{ old('plate_number', $vehicle?->plate_number) }}"
            required
            placeholder="Contoh: B 1234 ABC"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm uppercase focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
        @error('plate_number')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="production_year" class="block text-sm font-medium text-slate-700">Tahun Produksi</label>
        <input
            id="production_year"
            name="production_year"
            type="number"
            min="1990"
            max="{{ (int) date('Y') + 1 }}"
            value="{{ old('production_year', $vehicle?->production_year ?? date('Y')) }}"
            required
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
        @error('production_year')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="passenger_capacity" class="block text-sm font-medium text-slate-700">Kapasitas Penumpang</label>
        <input
            id="passenger_capacity"
            name="passenger_capacity"
            type="number"
            min="1"
            max="50"
            value="{{ old('passenger_capacity', $vehicle?->passenger_capacity ?? 2) }}"
            required
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
        @error('passenger_capacity')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="transmission" class="block text-sm font-medium text-slate-700">Transmisi</label>
        <select
            id="transmission"
            name="transmission"
            required
            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
            <option value="automatic" @selected(old('transmission', $vehicle?->transmission) === 'automatic')>Automatic (Matic)</option>
            <option value="manual" @selected(old('transmission', $vehicle?->transmission) === 'manual')>Manual</option>
        </select>
        @error('transmission')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="fuel_type" class="block text-sm font-medium text-slate-700">Bahan Bakar</label>
        <select
            id="fuel_type"
            name="fuel_type"
            required
            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
            @foreach (['bensin' => 'Bensin', 'diesel' => 'Diesel', 'listrik' => 'Listrik', 'hybrid' => 'Hybrid'] as $value => $label)
                <option value="{{ $value }}" @selected(old('fuel_type', $vehicle?->fuel_type ?? 'bensin') === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('fuel_type')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="price_per_day" class="block text-sm font-medium text-slate-700">Harga Sewa per Hari (Rp)</label>
        <input
            id="price_per_day"
            name="price_per_day"
            type="number"
            min="1000"
            step="1000"
            value="{{ old('price_per_day', $vehicle ? (int) $vehicle->price_per_day : '') }}"
            required
            placeholder="Contoh: 350000"
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >
        @error('price_per_day')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
        <textarea
            id="description"
            name="description"
            rows="3"
            placeholder="Fasilitas, kondisi, atau informasi tambahan kendaraan..."
            class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
        >{{ old('description', $vehicle?->description) }}</textarea>
        @error('description')
            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="images" class="block text-sm font-medium text-slate-700">
            {{ $vehicle ? 'Tambah Foto Kendaraan' : 'Foto Kendaraan' }}
            <span class="text-slate-400 font-normal">(opsional, maks. 6 file, JPG/PNG/WEBP maks. 2 MB)</span>
        </label>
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
