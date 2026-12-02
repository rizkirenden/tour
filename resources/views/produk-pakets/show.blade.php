@extends('layouts.app')

@section('title', 'Detail Produk - Arrum Tour')
@section('page-title', 'Detail Produk Paket')

@section('breadcrumb')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <a href="{{ route('master.produk.index') }}" class="text-gray-500 hover:text-yellow-600">Master Data</a>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <a href="{{ route('master.produk.index') }}" class="text-gray-500 hover:text-yellow-600">Produk Paket</a>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <span class="text-gray-500 font-medium">Detail</span>
    </li>
@endsection

@section('content')
    @php
        $bulanList = collect(range(1, 12))
            ->map(fn($b) => ['value' => $b, 'label' => \Carbon\Carbon::create(2000, $b, 1)->translatedFormat('F')])
            ->values();
        $tahunList = range((int) date('Y'), (int) date('Y') + 5);
    @endphp

    <div class="mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h5 class="text-sm font-semibold text-gray-700">Detail Produk</h5>
                    <p class="text-xs text-gray-400 mt-0.5">Informasi lengkap produk paket</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('master.produk.edit', $produk->id_produk) }}"
                        class="inline-flex items-center px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition text-sm font-medium shadow-sm hover:shadow">
                        <i class="fas fa-edit mr-2"></i> Edit
                    </a>
                    <a href="{{ route('master.produk.index') }}"
                        class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm font-medium">
                        <i class="fas fa-arrow-left mr-2"></i> Kembali
                    </a>
                </div>
            </div>

            <div class="p-6">
                <!-- Header Produk -->
                <div
                    class="bg-gradient-to-r from-yellow-50 to-yellow-100/50 rounded-xl p-6 mb-6 border border-yellow-200/50">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-3 flex-wrap">
                                <h2 class="text-2xl font-bold text-gray-800">{{ $produk->nama_produk }}</h2>
                                <span class="px-3 py-1 bg-yellow-500 text-white text-xs font-medium rounded-full">
                                    {{ $produk->kategori ?? 'Umum' }}
                                </span>
                                {!! $produk->status_badge !!}
                            </div>
                            @if ($produk->include_tur)
                                <p class="text-xs text-blue-600 mt-1">
                                    <i class="fas fa-route mr-1"></i> Umroh Plus:
                                    {{ $produk->paketTour->kota_tujuan ?? '-' }}
                                </p>
                            @endif
                            <p class="text-sm text-gray-500 mt-1">
                                <i class="fas fa-clock mr-1"></i> Durasi: {{ $produk->durasi_hari }} Hari
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-400">Bulan Keberangkatan</p>
                            <p class="text-lg font-bold text-blue-600">{{ $produk->keberangkatan->count() }} bulan</p>
                            <p class="text-xs text-gray-400">{{ $produk->hargaBulanan->count() }} baris harga</p>
                        </div>
                    </div>
                </div>

                <!-- Grid Informasi -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Informasi Dasar -->
                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-info-circle text-yellow-500 mr-2"></i> Informasi Dasar
                        </h6>
                        <dl class="space-y-3">
                            <div class="flex justify-between text-sm border-b border-gray-100 pb-2">
                                <dt class="text-gray-500">Kategori</dt>
                                <dd class="font-medium text-gray-700">{{ $produk->kategori ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between text-sm border-b border-gray-100 pb-2">
                                <dt class="text-gray-500">Nama Produk</dt>
                                <dd class="font-medium text-gray-700">{{ $produk->nama_produk }}</dd>
                            </div>
                            <div class="flex justify-between text-sm border-b border-gray-100 pb-2">
                                <dt class="text-gray-500">Umroh Plus</dt>
                                <dd>{!! $produk->include_tur_badge !!}</dd>
                            </div>
                            <div class="flex justify-between text-sm border-b border-gray-100 pb-2">
                                <dt class="text-gray-500">Bulan Keberangkatan</dt>
                                <dd class="font-medium text-blue-600">{{ $produk->keberangkatan->count() }} bulan</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Durasi Detail -->
                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-clock text-yellow-500 mr-2"></i> Detail Durasi
                        </h6>
                        <dl class="space-y-3">
                            <div class="flex justify-between text-sm border-b border-gray-100 pb-2">
                                <dt class="text-gray-500">Durasi Perjalanan</dt>
                                <dd class="font-medium text-gray-700">{{ $produk->durasi_perjalanan_formatted }}</dd>
                            </div>
                            <div class="flex justify-between text-sm border-b border-gray-100 pb-2">
                                <dt class="text-gray-500">Durasi Mekkah</dt>
                                <dd class="font-medium text-gray-700">{{ $produk->durasi_mekkah ?? 0 }} Hari</dd>
                            </div>
                            <div class="flex justify-between text-sm border-b border-gray-100 pb-2">
                                <dt class="text-gray-500">Durasi Madinah</dt>
                                <dd class="font-medium text-gray-700">{{ $produk->durasi_madinah ?? 0 }} Hari</dd>
                            </div>
                            @if ($produk->include_tur)
                                <div class="flex justify-between text-sm border-b border-gray-100 pb-2">
                                    <dt class="text-gray-500">Durasi Umroh Plus</dt>
                                    <dd class="font-medium text-blue-600">{{ $produk->durasi_tour ?? 0 }} Hari</dd>
                                </div>
                            @endif
                            <div class="flex justify-between text-sm font-medium pt-2">
                                <dt class="text-gray-700">Total Durasi</dt>
                                <dd class="font-bold text-yellow-600">{{ $produk->durasi_hari }} Hari</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Keberangkatan + Harga per Kota Asal -->
                <div class="mt-6 bg-gray-50 rounded-xl p-5 border border-gray-100">
                    <div class="flex flex-wrap items-center justify-between mb-4">
                        <h6 class="text-sm font-semibold text-gray-700 flex items-center">
                            <i class="fas fa-plane-departure text-yellow-500 mr-2"></i> Bulan Keberangkatan & Harga
                            <span class="ml-2 text-xs bg-purple-100 text-purple-800 px-2 py-0.5 rounded-full">
                                {{ $produk->keberangkatan->count() }} bulan
                            </span>
                        </h6>
                        <button type="button" onclick="toggleFormTambahKeberangkatan()"
                            class="inline-flex items-center px-3 py-1.5 bg-yellow-500 text-white text-xs rounded-lg hover:bg-yellow-600 transition">
                            <i class="fas fa-plus mr-1"></i> Tambah Bulan Keberangkatan
                        </button>
                    </div>

                    <!-- Form Tambah Keberangkatan -->
                    <div id="formTambahKeberangkatan" class="hidden mb-4 p-4 bg-white rounded-lg border border-gray-200">
                        <form action="{{ route('master.produk.keberangkatan.store', $produk->id_produk) }}" method="POST">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Bulan <span
                                            class="text-red-500">*</span></label>
                                    <select name="bulan"
                                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500"
                                        required>
                                        <option value="">Pilih Bulan</option>
                                        @foreach ($bulanList as $b)
                                            <option value="{{ $b['value'] }}">{{ $b['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Tahun <span
                                            class="text-red-500">*</span></label>
                                    <select name="tahun"
                                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500"
                                        required>
                                        <option value="">Pilih Tahun</option>
                                        @foreach ($tahunList as $y)
                                            <option value="{{ $y }}">{{ $y }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex items-end">
                                    <label class="flex items-center gap-1 text-xs">
                                        <input type="checkbox" name="is_active" value="1" checked>
                                        Aktif
                                    </label>
                                </div>
                                <div class="flex items-end gap-2">
                                    <button type="submit"
                                        class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition text-sm">
                                        <i class="fas fa-save mr-1"></i> Simpan
                                    </button>
                                    <button type="button" onclick="toggleFormTambahKeberangkatan()"
                                        class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            <p class="text-xs text-gray-400 mt-2">Setelah bulan ditambahkan, tambahkan harga per kota
                                asalnya.</p>
                        </form>
                    </div>

                    @forelse ($produk->keberangkatan as $k)
                        @php
                            // Urutkan harga: tahun -> bulan -> kota
                            $hargas = $k->hargas->sortBy([['tahun', 'asc'], ['bulan', 'asc'], ['kota_asal_id', 'asc']]);
                            // Kombinasi kota+bulan+tahun yang sudah terpakai di keberangkatan ini
                            $kombinasiTerpakai = $hargas
                                ->map(fn($h) => $h->kota_asal_id . '|' . $h->bulan . '|' . $h->tahun)
                                ->all();
                        @endphp

                        <!-- Card per bulan keberangkatan -->
                        <div class="bg-white rounded-xl border border-gray-200 p-4 mb-4"
                            id="keberangkatan-row-{{ $k->id }}">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <div class="flex items-center gap-3">
                                    <h6 class="text-sm font-bold text-gray-800">
                                        <i class="fas fa-calendar-alt text-yellow-500 mr-1"></i>
                                        Keberangkatan: {{ $k->bulan_formatted }} {{ $k->tahun }}
                                    </h6>
                                    <button onclick="toggleKeberangkatan({{ $k->id }})"
                                        class="status-badge-keb-{{ $k->id }} transition-all duration-200 cursor-pointer">
                                        <span
                                            class="px-2 py-1 rounded-full text-xs font-medium
                                            {{ $k->is_active ? 'bg-purple-100 text-purple-700 hover:bg-purple-200' : 'bg-gray-100 text-gray-500 hover:bg-gray-200' }}">
                                            {{ $k->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </button>
                                    <form id="toggle-keb-form-{{ $k->id }}"
                                        action="{{ route('master.produk.keberangkatan.toggle', $k->id) }}" method="POST"
                                        class="hidden">
                                        @csrf
                                        @method('PATCH')
                                    </form>
                                    <span class="text-xs text-gray-400">{{ $hargas->count() }} baris harga</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" onclick="toggleFormTambah({{ $k->id }})"
                                        class="inline-flex items-center px-3 py-1.5 bg-yellow-500 text-white text-xs rounded-lg hover:bg-yellow-600 transition">
                                        <i class="fas fa-plus mr-1"></i> Tambah Harga
                                    </button>
                                    <button type="button" onclick="confirmDeleteKeberangkatan({{ $k->id }})"
                                        class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition"
                                        title="Hapus bulan beserta harganya">
                                        <i class="fas fa-trash text-xs"></i>
                                    </button>
                                    <form id="delete-keb-form-{{ $k->id }}"
                                        action="{{ route('master.produk.keberangkatan.destroy', $k->id) }}"
                                        method="POST" class="hidden">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                </div>
                            </div>

                            <p class="text-xs text-gray-400 mb-3">
                                <i class="fas fa-info-circle mr-1"></i>
                                Satu keberangkatan bisa punya banyak baris harga dengan <strong>kota, bulan & tahun
                                    berbeda</strong>. Kombinasi kota+bulan+tahun tidak boleh dobel.
                            </p>

                            <!-- Form Tambah Harga (untuk keberangkatan ini) -->
                            <div id="formTambahHarga-{{ $k->id }}"
                                class="hidden mb-4 p-4 bg-gray-50 rounded-lg border border-gray-200">
                                <form action="{{ route('master.produk.harga-bulanan.store', $k->id) }}" method="POST"
                                    enctype="multipart/form-data" onsubmit="return validateHargaForm(this)">
                                    @csrf
                                    <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Bulan Harga <span
                                                    class="text-red-500">*</span></label>
                                            <select name="bulan"
                                                class="sel-bulan-harga w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500"
                                                required>
                                                <option value="">Pilih</option>
                                                @foreach ($bulanList as $b)
                                                    <option value="{{ $b['value'] }}"
                                                        {{ $b['value'] == $k->bulan ? 'selected' : '' }}>
                                                        {{ $b['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Tahun Harga <span
                                                    class="text-red-500">*</span></label>
                                            <select name="tahun"
                                                class="sel-tahun-harga w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500"
                                                required>
                                                <option value="">Pilih</option>
                                                @foreach ($tahunList as $y)
                                                    <option value="{{ $y }}"
                                                        {{ $y == $k->tahun ? 'selected' : '' }}>{{ $y }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Kota Asal <span
                                                    class="text-red-500">*</span></label>
                                            <select name="kota_asal_id"
                                                class="select-kota w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500"
                                                required>
                                                <option value="">Pilih Kota</option>
                                                @foreach ($kotaAsals as $kota)
                                                    <option value="{{ $kota->id_kota }}">
                                                        {{ $kota->nama_kota }}{{ $kota->provinsi ? ' (' . $kota->provinsi . ')' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Harga (Rp) <span
                                                    class="text-red-500">*</span></label>
                                            <input type="text" name="harga" oninput="formatRupiah(this)"
                                                class="input-harga w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500"
                                                placeholder="0" required>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Kuota <span
                                                    class="text-gray-400">(0 = ∞)</span></label>
                                            <input type="number" name="kuota" value="0" min="0"
                                                class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500">
                                        </div>
                                        <div class="flex items-end gap-2">
                                            <label class="flex items-center gap-1 text-xs">
                                                <input type="checkbox" name="is_active" value="1" checked>
                                                Aktif
                                            </label>
                                        </div>
                                        <div class="md:col-span-4">
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Flyer</label>
                                            <input type="file" name="flyer" accept="image/*"
                                                class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500 file:mr-2 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:bg-yellow-50 file:text-yellow-700 hover:file:bg-yellow-100">
                                            <p class="text-xs text-gray-400 mt-1">PNG, JPG, JPEG, SVG (max 2MB)</p>
                                        </div>
                                        <div class="md:col-span-2 flex items-end gap-2">
                                            <button type="submit"
                                                class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition text-sm">
                                                <i class="fas fa-save mr-1"></i> Simpan
                                            </button>
                                            <button type="button" onclick="toggleFormTambah({{ $k->id }})"
                                                class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm">
                                                <i class="fas fa-times"></i> Batal
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Tabel harga per kota+periode (milik keberangkatan ini) -->
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b border-gray-200">
                                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase">
                                                No</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase">
                                                Periode Harga</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase">
                                                Kota Asal</th>
                                            <th class="px-3 py-2 text-right text-xs font-semibold text-gray-500 uppercase">
                                                Harga</th>
                                            <th
                                                class="px-3 py-2 text-center text-xs font-semibold text-gray-500 uppercase">
                                                Kuota</th>
                                            <th
                                                class="px-3 py-2 text-center text-xs font-semibold text-gray-500 uppercase">
                                                Flyer</th>
                                            <th
                                                class="px-3 py-2 text-center text-xs font-semibold text-gray-500 uppercase">
                                                Status</th>
                                            <th
                                                class="px-3 py-2 text-center text-xs font-semibold text-gray-500 uppercase">
                                                Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @forelse ($hargas->values() as $index => $harga)
                                            <tr class="hover:bg-gray-50 transition-colors"
                                                id="harga-row-{{ $harga->id }}">
                                                <td class="px-3 py-2 text-gray-600">{{ $index + 1 }}</td>
                                                <td class="px-3 py-2">
                                                    <span
                                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                                                        <i class="fas fa-calendar-day mr-1"></i>
                                                        {{ $harga->periode_formatted }}
                                                    </span>
                                                </td>
                                                <td class="px-3 py-2 font-medium text-gray-700">
                                                    @if ($harga->kotaAsal)
                                                        {{ $harga->kotaAsal->nama_kota }}
                                                        @if ($harga->kotaAsal->bandara_terdekat)
                                                            <span
                                                                class="block text-xs font-normal text-gray-400">{{ $harga->kotaAsal->bandara_terdekat }}</span>
                                                        @endif
                                                    @else
                                                        <span class="text-xs text-red-500">Kota belum diisi</span>
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2 text-right font-bold text-yellow-600">
                                                    {{ $harga->harga_formatted }}
                                                </td>
                                                <td class="px-3 py-2 text-center">
                                                    {!! $harga->kuota_badge !!}
                                                </td>
                                                <td class="px-3 py-2 text-center">
                                                    @if ($harga->flyer_url)
                                                        <a href="{{ $harga->flyer_url }}" target="_blank"
                                                            class="inline-flex items-center gap-1 text-blue-500 hover:text-blue-700">
                                                            <i class="fas fa-image"></i>
                                                            <span class="text-xs">Lihat</span>
                                                        </a>
                                                    @else
                                                        <span class="text-xs text-gray-400">-</span>
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2 text-center">
                                                    <button onclick="toggleHargaBulanan({{ $harga->id }})"
                                                        class="status-badge-{{ $harga->id }} transition-all duration-200 cursor-pointer">
                                                        <span
                                                            class="px-2 py-1 rounded-full text-xs font-medium
                                                            {{ $harga->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-500 hover:bg-gray-200' }}">
                                                            {{ $harga->is_active ? 'Aktif' : 'Nonaktif' }}
                                                        </span>
                                                    </button>
                                                    <form id="toggle-harga-form-{{ $harga->id }}"
                                                        action="{{ route('master.produk.harga-bulanan.toggle', $harga->id) }}"
                                                        method="POST" class="hidden">
                                                        @csrf
                                                        @method('PATCH')
                                                    </form>
                                                </td>
                                                <td class="px-3 py-2 text-center">
                                                    <div class="flex items-center justify-center gap-1">
                                                        <button type="button" onclick="openEditModal(this)"
                                                            data-id="{{ $harga->id }}"
                                                            data-harga="{{ json_encode([
                                                                'kota_asal_id' => $harga->kota_asal_id,
                                                                'bulan' => (int) $harga->bulan,
                                                                'tahun' => (int) $harga->tahun,
                                                                'harga' => (int) $harga->harga,
                                                                'kuota' => (int) ($harga->kuota ?? 0),
                                                                'is_active' => (bool) $harga->is_active,
                                                                'label' => $harga->periode_formatted,
                                                            ]) }}"
                                                            class="p-1.5 text-blue-500 hover:bg-blue-50 rounded-lg transition">
                                                            <i class="fas fa-edit text-xs"></i>
                                                        </button>
                                                        <button type="button"
                                                            onclick="confirmDeleteHarga({{ $harga->id }})"
                                                            class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition">
                                                            <i class="fas fa-trash text-xs"></i>
                                                        </button>
                                                        <form id="delete-harga-form-{{ $harga->id }}"
                                                            action="{{ route('master.produk.harga-bulanan.destroy', $harga->id) }}"
                                                            method="POST" class="hidden">
                                                            @csrf
                                                            @method('DELETE')
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="px-3 py-4 text-center text-gray-400 text-sm">
                                                    Belum ada harga untuk keberangkatan ini
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <div
                            class="px-3 py-6 text-center text-gray-400 text-sm bg-white rounded-xl border border-gray-200">
                            Belum ada data keberangkatan
                        </div>
                    @endforelse
                </div>

                <!-- Umroh Plus -->
                @if ($produk->include_tur && $produk->paketTour)
                    <div class="mt-6 bg-gray-50 rounded-xl p-5 border border-gray-100">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-route text-yellow-500 mr-2"></i> Umroh Plus
                        </h6>
                        <div class="bg-white rounded-lg p-4 border border-gray-200">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="text-gray-500">Kota Tujuan</span>
                                    <p class="font-medium text-gray-700">{{ $produk->paketTour->kota_tujuan ?? '-' }}</p>
                                </div>
                                <div>
                                    <span class="text-gray-500">Negara</span>
                                    <p class="font-medium text-gray-700">{{ $produk->paketTour->negara ?? '-' }}</p>
                                </div>
                            </div>
                            @if ($produk->paketTour->deskripsi)
                                <div class="mt-3 pt-3 border-t border-gray-100">
                                    <span class="text-gray-500 text-sm">Deskripsi</span>
                                    <p class="text-sm text-gray-600 mt-1">{{ $produk->paketTour->deskripsi }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Hotel -->
                @if ($produk->include_tur && $produk->paketTour && $produk->paketTour->hotels->count() > 0)
                    <div class="mt-6 bg-gray-50 rounded-xl p-5 border border-gray-100">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-hotel text-yellow-500 mr-2"></i> Daftar Hotel
                            <span class="ml-2 text-xs bg-blue-100 text-blue-800 px-2 py-0.5 rounded-full">
                                {{ $produk->paketTour->hotels->count() }} Hotel
                            </span>
                        </h6>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase">No
                                        </th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Nama
                                            Hotel</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Kota
                                        </th>
                                        <th class="px-3 py-2 text-center text-xs font-semibold text-gray-500 uppercase">
                                            Bintang</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($produk->paketTour->hotels as $index => $hotel)
                                        <tr class="hover:bg-gray-50 transition-colors">
                                            <td class="px-3 py-2 text-gray-600">{{ $index + 1 }}</td>
                                            <td class="px-3 py-2 font-medium text-gray-700">{{ $hotel->nama_hotel }}</td>
                                            <td class="px-3 py-2 text-gray-600">{{ $hotel->kota ?? '-' }}</td>
                                            <td class="px-3 py-2 text-center">
                                                @if ($hotel->bintang)
                                                    <span class="text-yellow-500">
                                                        @for ($i = 1; $i <= $hotel->bintang; $i++)
                                                            <i class="fas fa-star text-xs"></i>
                                                        @endfor
                                                    </span>
                                                @else
                                                    <span class="text-gray-400 text-xs">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <!-- Deskripsi -->
                @if ($produk->deskripsi)
                    <div class="mt-6 bg-gray-50 rounded-xl p-5 border border-gray-100">
                        <h6 class="text-sm font-semibold text-gray-700 mb-3 flex items-center">
                            <i class="fas fa-align-left text-yellow-500 mr-2"></i> Deskripsi
                        </h6>
                        <p class="text-sm text-gray-600 leading-relaxed">{{ $produk->deskripsi }}</p>
                    </div>
                @endif

                <!-- Aksi Bawah -->
                <div class="mt-6 pt-6 border-t border-gray-100 flex flex-wrap items-center justify-end gap-3">
                    <button type="button" onclick="window.print()"
                        class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-medium">
                        <i class="fas fa-print mr-2"></i> Cetak
                    </button>
                    <a href="{{ route('master.produk.index') }}"
                        class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm font-medium">
                        <i class="fas fa-arrow-left mr-2"></i> Kembali
                    </a>
                    <a href="{{ route('master.produk.edit', $produk->id_produk) }}"
                        class="inline-flex items-center px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition text-sm font-medium shadow-sm hover:shadow">
                        <i class="fas fa-edit mr-2"></i> Edit Produk
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Harga -->
    <div id="editHargaModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeEditModal()"></div>
            <div class="relative bg-white rounded-2xl shadow-xl max-w-2xl w-full p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-edit text-yellow-500 mr-2"></i>
                        Edit Harga <span id="edit_label" class="text-sm font-normal text-gray-400"></span>
                    </h3>
                    <button type="button" onclick="closeEditModal()"
                        class="text-gray-400 hover:text-gray-600 transition">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>
                <form id="editHargaForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Bulan Harga <span class="text-red-500">*</span>
                                </label>
                                <select id="edit_bulan" name="bulan"
                                    class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition"
                                    required>
                                    <option value="">Pilih</option>
                                    @foreach ($bulanList as $b)
                                        <option value="{{ $b['value'] }}">{{ $b['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Tahun Harga <span class="text-red-500">*</span>
                                </label>
                                <select id="edit_tahun" name="tahun"
                                    class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition"
                                    required>
                                    <option value="">Pilih</option>
                                    @foreach ($tahunList as $y)
                                        <option value="{{ $y }}">{{ $y }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Kota Asal <span class="text-red-500">*</span>
                            </label>
                            <select id="edit_kota_asal_id" name="kota_asal_id"
                                class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition"
                                required>
                                <option value="">Pilih Kota</option>
                                @foreach ($kotaAsals as $kota)
                                    <option value="{{ $kota->id_kota }}">
                                        {{ $kota->nama_kota }}{{ $kota->provinsi ? ' (' . $kota->provinsi . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Harga (Rp) <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Rp</span>
                                    <input type="text" id="edit_harga" name="harga" oninput="formatRupiah(this)"
                                        class="input-harga w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition"
                                        placeholder="0" required>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Kuota <span class="text-gray-400 text-xs">(0 = Tidak Terbatas)</span>
                                </label>
                                <div class="relative">
                                    <input type="number" id="edit_kuota" name="kuota" min="0"
                                        class="w-full px-4 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition"
                                        placeholder="0">
                                    <span
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Orang</span>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Flyer</label>
                            <input type="file" id="edit_flyer" name="flyer" accept="image/*"
                                class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500 file:mr-2 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:bg-yellow-50 file:text-yellow-700 hover:file:bg-yellow-100">
                            <p class="text-xs text-gray-400 mt-1">PNG, JPG, JPEG, SVG (max 2MB). Kosongkan jika tidak ingin
                                mengganti.</p>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <input type="checkbox" id="edit_is_active" name="is_active" value="1"
                                class="w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500">
                            <label for="edit_is_active" class="text-sm font-medium text-gray-700 cursor-pointer">
                                Aktif
                            </label>
                        </div>
                        <div class="flex gap-3 pt-4 border-t border-gray-100">
                            <button type="button" onclick="closeEditModal()"
                                class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm font-medium">
                                <i class="fas fa-times mr-2"></i> Batal
                            </button>
                            <button type="submit"
                                class="flex-1 px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition text-sm font-medium shadow-sm hover:shadow">
                                <i class="fas fa-save mr-2"></i> Update
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // ============================================
        // FORMAT RUPIAH
        // ============================================
        function formatRupiah(element) {
            let value = element.value.replace(/[^,\d]/g, '');
            value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            element.value = value;
        }

        // ============================================
        // VALIDASI FORM TAMBAH HARGA (kota+bulan+tahun dobel)
        // ============================================
        function validateHargaForm(form) {
            const card = form.closest('[id^="keberangkatan-row-"]');
            const kebId = card ? card.id.replace('keberangkatan-row-', '') : null;

            const newKota = form.querySelector('.select-kota').value;
            const newBulan = form.querySelector('.sel-bulan-harga').value;
            const newTahun = form.querySelector('.sel-tahun-harga').value;

            if (!newKota || !newBulan || !newTahun) return true;

            // Ambil semua kombinasi terpakai dari row tabel di card ini
            const rows = card.querySelectorAll('tbody tr[id^="harga-row-"]');
            let dup = false;
            rows.forEach(tr => {
                const btn = tr.querySelector('button[data-harga]');
                if (!btn) return;
                try {
                    const d = JSON.parse(btn.dataset.harga);
                    if (String(d.kota_asal_id) === String(newKota) &&
                        String(d.bulan) === String(newBulan) &&
                        String(d.tahun) === String(newTahun)) {
                        dup = true;
                    }
                } catch (e) {}
            });

            if (dup) {
                alert('Kombinasi Kota + Bulan + Tahun harga tersebut sudah ada di keberangkatan ini!');
                return false;
            }
            return true;
        }

        // ============================================
        // HARGA PER KOTA
        // ============================================
        function toggleFormTambah(kebId) {
            document.getElementById('formTambahHarga-' + kebId).classList.toggle('hidden');
        }

        function toggleHargaBulanan(id) {
            if (!confirm('Ubah status harga ini?')) return;

            const form = document.getElementById('toggle-harga-form-' + id);
            const formData = new FormData(form);

            fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const badgeContainer = document.querySelector(`.status-badge-${id}`);
                        if (badgeContainer) {
                            badgeContainer.innerHTML = data.badge;
                        }
                        showToast('success', data.message);
                    } else {
                        showToast('error', data.message || 'Gagal mengubah status');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('error', 'Terjadi kesalahan saat mengubah status');
                });
        }

        function confirmDeleteHarga(id) {
            if (confirm('Yakin ingin menghapus harga ini?')) {
                document.getElementById('delete-harga-form-' + id).submit();
            }
        }

        function openEditModal(btn) {
            const id = btn.dataset.id;
            const d = JSON.parse(btn.dataset.harga);

            document.getElementById('edit_bulan').value = d.bulan ?? '';
            document.getElementById('edit_tahun').value = d.tahun ?? '';
            document.getElementById('edit_kota_asal_id').value = d.kota_asal_id ?? '';
            document.getElementById('edit_harga').value = Number(d.harga || 0).toLocaleString('id-ID');
            document.getElementById('edit_kuota').value = d.kuota || 0;
            document.getElementById('edit_is_active').checked = !!d.is_active;
            document.getElementById('edit_flyer').value = '';
            document.getElementById('edit_label').textContent = d.label ? '- ' + d.label : '';

            const form = document.getElementById('editHargaForm');
            form.action = `{{ route('master.produk.harga-bulanan.update', ['hargaId' => '__ID__']) }}`.replace('__ID__',
                id);

            document.getElementById('editHargaModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeEditModal() {
            document.getElementById('editHargaModal').classList.add('hidden');
            document.body.style.overflow = '';
            document.getElementById('editHargaForm').action = '';
        }

        // ============================================
        // KEBERANGKATAN
        // ============================================
        function toggleFormTambahKeberangkatan() {
            document.getElementById('formTambahKeberangkatan').classList.toggle('hidden');
        }

        function confirmDeleteKeberangkatan(id) {
            if (confirm('Yakin ingin menghapus bulan keberangkatan ini beserta SEMUA harga kotanya?')) {
                document.getElementById('delete-keb-form-' + id).submit();
            }
        }

        function toggleKeberangkatan(id) {
            if (!confirm('Ubah status keberangkatan ini?')) return;

            const form = document.getElementById('toggle-keb-form-' + id);
            const formData = new FormData(form);

            fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const badgeContainer = document.querySelector(`.status-badge-keb-${id}`);
                        if (badgeContainer) {
                            badgeContainer.innerHTML = data.badge;
                        }
                        showToast('success', data.message);
                    } else {
                        showToast('error', data.message || 'Gagal mengubah status');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('error', 'Terjadi kesalahan saat mengubah status');
                });
        }

        // ============================================
        // TOAST
        // ============================================
        function showToast(type, message) {
            let toastContainer = document.getElementById('toast-container');
            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.id = 'toast-container';
                toastContainer.className = 'fixed top-4 right-4 z-50 space-y-2 max-w-md';
                document.body.appendChild(toastContainer);
            }

            const toast = document.createElement('div');
            toast.className =
                `flex items-center gap-3 p-4 rounded-lg shadow-lg text-white transition-all transform translate-x-full ${type === 'success' ? 'bg-green-500' : 'bg-red-500'}`;
            toast.innerHTML = `
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                <span class="text-sm font-medium">${message}</span>
                <button onclick="this.parentElement.remove()" class="text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            `;

            toastContainer.appendChild(toast);
            setTimeout(() => toast.classList.remove('translate-x-full'), 100);
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        }

        // ============================================
        // DOM READY
        // ============================================
        document.addEventListener('DOMContentLoaded', function() {
            // Hilangkan titik ribuan di semua form harga sebelum submit
            document.addEventListener('submit', function(e) {
                e.target.querySelectorAll('.input-harga').forEach(input => {
                    if (input.value) {
                        input.value = input.value.replace(/\./g, '');
                    }
                });
            });

            const modal = document.getElementById('editHargaModal');
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === this) {
                        closeEditModal();
                    }
                });
            }
        });
    </script>
@endpush
