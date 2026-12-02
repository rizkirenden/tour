@extends('layouts.app')

@section('title', 'Edit Produk - Arrum Tour')
@section('page-title', 'Edit Produk Paket')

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
        <span class="text-gray-500 font-medium">Edit</span>
    </li>
@endsection

@section('content')
    @php
        $bulanList = collect(range(1, 12))
            ->map(fn($b) => ['value' => $b, 'label' => \Carbon\Carbon::create(2000, $b, 1)->translatedFormat('F')])
            ->values();
        $tahunMin = min((int) date('Y'), (int) ($produk->keberangkatan->min('tahun') ?? date('Y')));
        $tahunList = range($tahunMin, (int) date('Y') + 5);
        $kotaAsalJs = $kotaAsals
            ->map(fn($k) => ['id' => $k->id_kota, 'nama' => $k->nama_kota, 'provinsi' => $k->provinsi])
            ->values();

        if (old('keberangkatan') !== null) {
            // validasi gagal -> pakai input terakhir
            $kebItems = collect(old('keberangkatan'))
                ->map(function ($k) {
                    $kebBulan = $k['bulan'] ?? '';
                    $kebTahun = $k['tahun'] ?? '';

                    return [
                        'id' => $k['id'] ?? null,
                        'bulan' => $kebBulan,
                        'tahun' => $kebTahun,
                        'is_active' => isset($k['is_active']),
                        'periodes' => collect($k['periodes'] ?? [])
                            ->map(function ($p) {
                                return [
                                    'bulan' => $p['bulan'] ?? '',
                                    'tahun' => $p['tahun'] ?? '',
                                    'kotas' => collect($p['kotas'] ?? [])
                                        ->map(
                                            fn($h) => [
                                                'id' => $h['id'] ?? null,
                                                'kota_asal_id' => $h['kota_asal_id'] ?? '',
                                                'harga' => $h['harga'] ?? '',
                                                'kuota' => $h['kuota'] ?? 0,
                                                'is_active' => isset($h['is_active']),
                                            ],
                                        )
                                        ->values()
                                        ->all(),
                                ];
                            })
                            ->values()
                            ->all(),
                    ];
                })
                ->values()
                ->all();
        } else {
            // dari DB -> group hargas per bulan|tahun
            $kebItems = $produk->keberangkatan
                ->sortBy(['tahun', 'bulan'])
                ->values()
                ->map(function ($k) {
                    $grouped = $k->hargas
                        ->sortBy([['tahun', 'asc'], ['bulan', 'asc'], ['kota_asal_id', 'asc']])
                        ->groupBy(fn($h) => $h->bulan . '|' . $h->tahun)
                        ->map(function ($rows, $key) {
                            [$b, $t] = explode('|', $key);
                            return [
                                'bulan' => (int) $b,
                                'tahun' => (int) $t,
                                'kotas' => $rows
                                    ->map(
                                        fn($h) => [
                                            'id' => $h->id,
                                            'kota_asal_id' => $h->kota_asal_id,
                                            'harga' => $h->harga,
                                            'kuota' => $h->kuota ?? 0,
                                            'is_active' => (bool) $h->is_active,
                                            'flyer_url' => $h->flyer_url,
                                            'flyer_name' => $h->flyer ? basename($h->flyer) : '',
                                        ],
                                    )
                                    ->values()
                                    ->all(),
                            ];
                        })
                        ->values()
                        ->all();

                    if (empty($grouped)) {
                        $grouped = [['bulan' => $k->bulan, 'tahun' => $k->tahun, 'kotas' => []]];
                    }

                    return [
                        'id' => $k->id,
                        'bulan' => $k->bulan,
                        'tahun' => $k->tahun,
                        'is_active' => (bool) $k->is_active,
                        'periodes' => $grouped,
                    ];
                })
                ->all();
        }
    @endphp

    <div class="mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h5 class="text-sm font-semibold text-gray-700">Form Edit Produk</h5>
                    <p class="text-xs text-gray-400 mt-0.5">Edit informasi produk paket</p>
                </div>
                <a href="{{ route('master.produk.show', $produk->id_produk) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm font-medium">
                    <i class="fas fa-eye mr-2"></i> Lihat Detail
                </a>
            </div>

            <form action="{{ route('master.produk.update', $produk->id_produk) }}" method="POST"
                enctype="multipart/form-data" id="produkForm">
                @csrf
                @method('PUT')

                <div class="p-6 space-y-6">
                    <!-- Informasi Dasar -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-info-circle text-yellow-500 mr-2"></i> Informasi Dasar
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                    Nama Produk <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="nama_produk"
                                    value="{{ old('nama_produk', $produk->nama_produk) }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                    required>
                                @error('nama_produk')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Kategori</label>
                                <input type="text" name="kategori" value="{{ old('kategori', $produk->kategori) }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                                @error('kategori')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Deskripsi</label>
                            <textarea name="deskripsi" rows="3"
                                class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">{{ old('deskripsi', $produk->deskripsi) }}</textarea>
                        </div>
                    </div>

                    <!-- Bulan Keberangkatan & Harga -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-1 flex items-center">
                            <i class="fas fa-plane-departure text-yellow-500 mr-2"></i> Bulan Keberangkatan & Harga
                            <span class="text-red-500 ml-1">*</span>
                            <button type="button" onclick="addKeberangkatan()"
                                class="ml-auto text-xs bg-yellow-500 text-white px-3 py-1 rounded-lg hover:bg-yellow-600 transition">
                                <i class="fas fa-plus mr-1"></i> Tambah Bulan
                            </button>
                        </h6>
                        <p class="text-xs text-gray-400 mb-4">
                            Tiap keberangkatan bisa punya beberapa <strong>periode harga</strong>, tiap periode berisi
                            beberapa <strong>kota asal</strong>.
                        </p>

                        @if ($errors->has('keberangkatan') || $errors->has('keberangkatan.*'))
                            <div class="mb-3 p-3 bg-red-50 border border-red-200 rounded-lg space-y-1">
                                @foreach ($errors->get('keberangkatan') as $msg)
                                    <p class="text-red-600 text-xs">{{ $msg }}</p>
                                @endforeach
                                @foreach ($errors->get('keberangkatan.*') as $msgs)
                                    @foreach ($msgs as $msg)
                                        <p class="text-red-600 text-xs">{{ $msg }}</p>
                                    @endforeach
                                @endforeach
                            </div>
                        @endif

                        <div id="keberangkatanList"></div>
                    </div>

                    <!-- Durasi -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-clock text-yellow-500 mr-2"></i> Detail Durasi
                        </h6>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Durasi Perjalanan</label>
                            <div class="relative">
                                <input type="number" name="durasi_perjalanan" id="durasi_perjalanan"
                                    value="{{ old('durasi_perjalanan', $produk->durasi_perjalanan) }}"
                                    oninput="calculateTotalDurasi()"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                    min="0">
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Hari</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Durasi Mekkah</label>
                                <div class="relative">
                                    <input type="number" name="durasi_mekkah" id="durasi_mekkah"
                                        value="{{ old('durasi_mekkah', $produk->durasi_mekkah ?? 4) }}"
                                        oninput="calculateTotalDurasi()"
                                        class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                        min="0">
                                    <span
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Hari</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Durasi Madinah</label>
                                <div class="relative">
                                    <input type="number" name="durasi_madinah" id="durasi_madinah"
                                        value="{{ old('durasi_madinah', $produk->durasi_madinah ?? 4) }}"
                                        oninput="calculateTotalDurasi()"
                                        class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                        min="0">
                                    <span
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Hari</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Durasi Umroh Plus
                                (otomatis)</label>
                            <div class="relative">
                                <input type="number" name="durasi_tour" id="durasi_tour"
                                    value="{{ old('durasi_tour', $produk->durasi_tour ?? 0) }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl bg-gray-100 cursor-not-allowed text-sm"
                                    readonly disabled>
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Hari</span>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Total Durasi Hari</label>
                            <div class="relative">
                                <input type="number" name="durasi_hari" id="durasi_hari"
                                    value="{{ old('durasi_hari', $produk->durasi_hari) }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl bg-gray-100 cursor-not-allowed text-sm"
                                    readonly disabled>
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Hari</span>
                            </div>
                        </div>
                    </div>

                    <!-- Opsi Lainnya -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-cogs text-yellow-500 mr-2"></i> Opsi Lainnya
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Include Umroh Plus</label>
                                <select name="include_tur" id="include_tur"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                    onchange="togglePaketTour()">
                                    <option value="0"
                                        {{ old('include_tur', $produk->include_tur) == 0 ? 'selected' : '' }}>Tidak
                                    </option>
                                    <option value="1"
                                        {{ old('include_tur', $produk->include_tur) == 1 ? 'selected' : '' }}>Ya</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Status</label>
                                <select name="is_active"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                                    <option value="1"
                                        {{ old('is_active', $produk->is_active) == 1 ? 'selected' : '' }}>Aktif</option>
                                    <option value="0"
                                        {{ old('is_active', $produk->is_active) == 0 ? 'selected' : '' }}>Tidak Aktif
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Pilih Umroh Plus -->
                    <div id="paketTourSection" class="border-b border-gray-200 pb-4"
                        style="display: {{ $produk->include_tur ? 'block' : 'none' }};">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-route text-yellow-500 mr-2"></i> Pilih Umroh Plus
                        </h6>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Umroh Plus</label>
                            <select name="paket_tour_id" id="paket_tour_id"
                                class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                onchange="loadPaketTourInfo(this.value)">
                                <option value="">-- Pilih Umroh Plus --</option>
                                @foreach ($paketTours as $tour)
                                    <option value="{{ $tour->id_paket_tour }}"
                                        {{ old('paket_tour_id', $produk->paket_tour_id) == $tour->id_paket_tour ? 'selected' : '' }}>
                                        {{ $tour->kota_tujuan ?? 'Umroh Plus' }} - {{ $tour->negara ?? '' }}
                                        ({{ $tour->durasi_hari ?? 0 }} Hari)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div id="paketTourInfo"
                            class="mt-3 bg-blue-50 rounded-lg p-3 border border-blue-200 {{ $produk->paket_tour_id ? '' : 'hidden' }}">
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-2 text-sm">
                                <div><span class="text-gray-500">Kota:</span> <span id="info_kota"
                                        class="font-medium">{{ $produk->paketTour->kota_tujuan ?? '-' }}</span></div>
                                <div><span class="text-gray-500">Negara:</span> <span id="info_negara"
                                        class="font-medium">{{ $produk->paketTour->negara ?? '-' }}</span></div>
                                <div><span class="text-gray-500">Durasi:</span> <span id="info_durasi"
                                        class="font-medium text-blue-600">{{ ($produk->paketTour->durasi_hari ?? 0) . ' Hari' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                        <a href="{{ route('master.produk.index') }}"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition-colors text-sm font-medium">Batal</a>
                        <button type="submit"
                            class="px-4 py-2 bg-yellow-500 text-white rounded-xl hover:bg-yellow-600 transition-colors text-sm font-medium shadow-sm hover:shadow">
                            <i class="fas fa-save mr-2"></i> Update
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const KOTA_ASAL = @json($kotaAsalJs);
        const BULAN = @json($bulanList);
        const TAHUN = @json($tahunList);
        const INITIAL = @json($kebItems);

        const INPUT = 'w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500';

        function esc(v) {
            return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g,
                '&quot;');
        }

        function fmtRupiah(n) {
            if (n === '' || n === null || n === undefined) return '';
            return String(parseInt(n) || 0).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function formatRupiah(el) {
            let v = el.value.replace(/[^,\d]/g, '');
            el.value = v.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function nextIndex(root, selector, attr) {
            let max = -1;
            root.querySelectorAll(selector).forEach(el => {
                const n = parseInt(el.dataset[attr]);
                if (!isNaN(n) && n > max) max = n;
            });
            return max + 1;
        }

        function bulanOptions(sel) {
            return BULAN.map(b =>
                `<option value="${b.value}" ${String(sel) === String(b.value) ? 'selected' : ''}>${esc(b.label)}</option>`
                ).join('');
        }

        function tahunOptions(sel) {
            return TAHUN.map(y => `<option value="${y}" ${String(sel) === String(y) ? 'selected' : ''}>${y}</option>`).join(
                '');
        }

        function kotaOptions(sel) {
            return KOTA_ASAL.map(k =>
                `<option value="${k.id}" ${String(sel) === String(k.id) ? 'selected' : ''}>${esc(k.nama)}${k.provinsi ? ' (' + esc(k.provinsi) + ')' : ''}</option>`
                ).join('');
        }

        function kotaRowHtml(i, p, kIdx, k = {}) {
            const base = `keberangkatan[${i}][periodes][${p}][kotas][${kIdx}]`;
            const aktif = k.is_active === undefined ? true : !!k.is_active;
            const kuota = k.kuota === undefined || k.kuota === null || k.kuota === '' ? 0 : k.kuota;
            const flyerUrl = k.flyer_url || '';
            const flyerName = k.flyer_name || '';

            return `
            <div class="kota-row grid grid-cols-1 md:grid-cols-6 gap-3 items-start bg-white p-3 rounded-lg border border-gray-200 mb-2" data-k="${kIdx}">
                ${k.id ? `<input type="hidden" name="${base}[id]" value="${esc(k.id)}">` : ''}
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Kota Asal <span class="text-red-500">*</span></label>
                    <select name="${base}[kota_asal_id]" class="select-kota ${INPUT}" required>
                        <option value="">Pilih Kota</option>
                        ${kotaOptions(k.kota_asal_id)}
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Harga (Rp) <span class="text-red-500">*</span></label>
                    <input type="text" name="${base}[harga]" value="${esc(fmtRupiah(k.harga))}"
                        oninput="formatRupiah(this)" class="input-harga ${INPUT}" placeholder="0" required>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Kuota <span class="text-gray-400">(0 = ∞)</span></label>
                    <input type="number" name="${base}[kuota]" value="${esc(kuota)}" min="0" class="${INPUT}" placeholder="0">
                </div>
                <div class="md:col-span-2 flyer-wrap">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Flyer</label>
                    <div class="flyer-preview ${flyerUrl ? '' : 'hidden'} mb-1">
                        <img ${flyerUrl ? `src="${esc(flyerUrl)}"` : ''} data-original="${esc(flyerUrl)}" class="max-h-16 rounded">
                        <p class="flyer-preview-name text-xs text-gray-500 mt-1 truncate">${esc(flyerName)}</p>
                    </div>
                    <input type="file" name="${base}[flyer]" accept="image/*" onchange="previewFlyer(this)"
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm file:mr-2 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-sm file:bg-yellow-50 file:text-yellow-700">
                    <p class="text-xs text-gray-400 mt-1">${flyerUrl ? 'Kosongkan jika tidak ganti' : 'Max 2MB'}</p>
                </div>
                <div class="flex items-center gap-2 pt-6">
                    <label class="flex items-center gap-1 text-xs">
                        <input type="checkbox" name="${base}[is_active]" value="1" ${aktif ? 'checked' : ''}> Aktif
                    </label>
                    <button type="button" onclick="removeKota(this)" class="text-red-500 hover:text-red-700 text-sm ml-auto">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>`;
        }

        function periodeBlockHtml(i, p, per = {}) {
            const kotas = (per.kotas && per.kotas.length) ? per.kotas : [{}];
            return `
            <div class="periode-block bg-white rounded-lg border border-blue-200 p-3 mb-3" data-p="${p}">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="text-xs font-semibold text-blue-700"><i class="fas fa-calendar-day mr-1"></i> Periode Harga</span>
                    <select name="keberangkatan[${i}][periodes][${p}][bulan]" class="sel-bulan-periode ${INPUT} w-auto" required>
                        <option value="">Bulan</option>${bulanOptions(per.bulan)}
                    </select>
                    <select name="keberangkatan[${i}][periodes][${p}][tahun]" class="sel-tahun-periode ${INPUT} w-auto" required>
                        <option value="">Tahun</option>${tahunOptions(per.tahun)}
                    </select>
                    <button type="button" onclick="addKota(this)"
                        class="ml-auto text-xs bg-blue-500 text-white px-3 py-1 rounded-lg hover:bg-blue-600 transition">
                        <i class="fas fa-plus mr-1"></i> Tambah Kota
                    </button>
                    <button type="button" onclick="removePeriode(this)" class="text-red-500 hover:text-red-700 text-xs">
                        <i class="fas fa-trash"></i> Hapus
                    </button>
                </div>
                <div class="kota-list">
                    ${kotas.map((k, kIdx) => kotaRowHtml(i, p, kIdx, k)).join('')}
                </div>
            </div>`;
        }

        function kebCardHtml(i, k = {}) {
            const periodes = (k.periodes && k.periodes.length) ? k.periodes : [{
                bulan: k.bulan || '',
                tahun: k.tahun || '',
                kotas: [{}]
            }];
            const aktif = k.is_active === undefined ? true : !!k.is_active;

            return `
            <div class="keb-card bg-gray-50 rounded-xl border border-gray-200 p-4 mb-4" data-index="${i}">
                ${k.id ? `<input type="hidden" name="keberangkatan[${i}][id]" value="${esc(k.id)}">` : ''}
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end mb-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Bulan Keberangkatan <span class="text-red-500">*</span></label>
                        <select name="keberangkatan[${i}][bulan]" class="sel-bulan ${INPUT}" required>
                            <option value="">Pilih Bulan</option>${bulanOptions(k.bulan)}
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Tahun Keberangkatan <span class="text-red-500">*</span></label>
                        <select name="keberangkatan[${i}][tahun]" class="sel-tahun ${INPUT}" required>
                            <option value="">Pilih Tahun</option>${tahunOptions(k.tahun)}
                        </select>
                    </div>
                    <div class="flex items-center">
                        <label class="flex items-center gap-1 text-xs">
                            <input type="checkbox" name="keberangkatan[${i}][is_active]" value="1" ${aktif ? 'checked' : ''}> Aktif
                        </label>
                    </div>
                    <div class="text-right">
                        <button type="button" onclick="removeKeberangkatan(this)" class="text-red-500 hover:text-red-700 text-sm">
                            <i class="fas fa-trash mr-1"></i> Hapus Keberangkatan
                        </button>
                    </div>
                </div>
                <div class="border-t border-gray-200 pt-3">
                    <div class="flex items-center justify-between mb-2">
                        <p class="text-xs font-semibold text-gray-600">
                            <i class="fas fa-tags text-blue-500 mr-1"></i> Periode Harga
                        </p>
                        <button type="button" onclick="addPeriode(this)"
                            class="text-xs bg-blue-600 text-white px-3 py-1 rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-plus mr-1"></i> Tambah Periode Harga
                        </button>
                    </div>
                    <div class="periode-list">
                        ${periodes.map((p, pIdx) => periodeBlockHtml(i, pIdx, p)).join('')}
                    </div>
                </div>
            </div>`;
        }

        function addKeberangkatan() {
            const list = document.getElementById('keberangkatanList');
            const idx = nextIndex(list, '.keb-card', 'index');
            list.insertAdjacentHTML('beforeend', kebCardHtml(idx, {}));
        }

        function removeKeberangkatan(btn) {
            const card = btn.closest('.keb-card');
            if (document.querySelectorAll('.keb-card').length <= 1) {
                alert('Minimal 1 bulan keberangkatan!');
                return;
            }
            if (confirm('Hapus keberangkatan ini?')) card.remove();
        }

        function addPeriode(btn) {
            const card = btn.closest('.keb-card');
            const list = card.querySelector('.periode-list');
            const p = nextIndex(list, '.periode-block', 'p');
            list.insertAdjacentHTML('beforeend', periodeBlockHtml(card.dataset.index, p, {
                bulan: card.querySelector('.sel-bulan').value,
                tahun: card.querySelector('.sel-tahun').value,
                kotas: [{}],
            }));
        }

        function removePeriode(btn) {
            const block = btn.closest('.periode-block');
            const card = btn.closest('.keb-card');
            if (card.querySelectorAll('.periode-block').length <= 1) {
                alert('Minimal 1 periode harga!');
                return;
            }
            if (confirm('Hapus periode ini beserta kotanya?')) block.remove();
        }

        function addKota(btn) {
            const block = btn.closest('.periode-block');
            const list = block.querySelector('.kota-list');
            const p = block.dataset.p;
            const i = block.closest('.keb-card').dataset.index;
            const kIdx = nextIndex(list, '.kota-row', 'k');
            list.insertAdjacentHTML('beforeend', kotaRowHtml(i, p, kIdx, {}));
        }

        function removeKota(btn) {
            const row = btn.closest('.kota-row');
            const block = btn.closest('.periode-block');
            if (block.querySelectorAll('.kota-row').length <= 1) {
                alert('Minimal 1 kota per periode!');
                return;
            }
            if (confirm('Hapus kota ini?')) row.remove();
        }

        function previewFlyer(input) {
            const wrap = input.closest('.flyer-wrap');
            if (!wrap) return;
            const preview = wrap.querySelector('.flyer-preview');
            const img = preview.querySelector('img');
            const nameEl = preview.querySelector('.flyer-preview-name');
            const original = img.dataset.original || '';

            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (!file.type.startsWith('image/')) {
                    alert('File harus gambar!');
                    input.value = '';
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    alert('Max 2MB!');
                    input.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = e => {
                    img.src = e.target.result;
                    nameEl.textContent = file.name;
                    preview.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            } else if (original) {
                img.src = original;
                nameEl.textContent = original.split('/').pop();
            } else {
                img.removeAttribute('src');
                nameEl.textContent = '';
                preview.classList.add('hidden');
            }
        }

        function togglePaketTour() {
            const inc = document.getElementById('include_tur');
            const sec = document.getElementById('paketTourSection');
            const sel = document.getElementById('paket_tour_id');
            if (inc.value === '1') {
                sec.style.display = 'block';
                if (sel.value) loadPaketTourInfo(sel.value);
            } else {
                sec.style.display = 'none';
                sel.value = '';
                document.getElementById('paketTourInfo').classList.add('hidden');
                document.getElementById('durasi_tour').value = 0;
                calculateTotalDurasi();
            }
        }

        function loadPaketTourInfo(id) {
            const info = document.getElementById('paketTourInfo');
            const dur = document.getElementById('durasi_tour');
            if (!id) {
                info.classList.add('hidden');
                dur.value = 0;
                calculateTotalDurasi();
                return;
            }
            info.classList.remove('hidden');
            fetch(`/master/get-paket-tour-info/${id}`)
                .then(r => r.json())
                .then(data => {
                    document.getElementById('info_kota').textContent = data.kota_tujuan || '-';
                    document.getElementById('info_negara').textContent = data.negara || '-';
                    document.getElementById('info_durasi').textContent = (data.durasi_hari || 0) + ' Hari';
                    dur.value = data.durasi_hari || 0;
                    calculateTotalDurasi();
                });
        }

        function calculateTotalDurasi() {
            const a = +document.getElementById('durasi_perjalanan').value || 0;
            const b = +document.getElementById('durasi_mekkah').value || 0;
            const c = +document.getElementById('durasi_madinah').value || 0;
            const d = +document.getElementById('durasi_tour').value || 0;
            document.getElementById('durasi_hari').value = Math.round(a + b + c + d);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const list = document.getElementById('keberangkatanList');
            const items = INITIAL.length ? INITIAL : [{}];
            items.forEach((k, i) => list.insertAdjacentHTML('beforeend', kebCardHtml(i, k)));

            const form = document.getElementById('produkForm');
            form.addEventListener('submit', function(e) {
                const seen = new Set();
                let dup = false;
                document.querySelectorAll('.keb-card').forEach(card => {
                    const key = card.querySelector('.sel-tahun').value + '-' + card.querySelector(
                        '.sel-bulan').value;
                    if (seen.has(key)) dup = true;
                    seen.add(key);
                });
                if (dup) {
                    e.preventDefault();
                    alert('Bulan keberangkatan dobel!');
                    return;
                }

                document.querySelectorAll('.keb-card').forEach(card => {
                    const seenKomb = new Set();
                    card.querySelectorAll('.kota-row').forEach(row => {
                        const block = row.closest('.periode-block');
                        const kota = row.querySelector('.select-kota').value;
                        const b = block.querySelector('.sel-bulan-periode').value;
                        const t = block.querySelector('.sel-tahun-periode').value;
                        if (kota && b && t) {
                            const key = `${kota}|${b}|${t}`;
                            if (seenKomb.has(key)) dup = true;
                            seenKomb.add(key);
                        }
                    });
                });
                if (dup) {
                    e.preventDefault();
                    alert('Ada kota yang sama di periode yang sama dalam satu keberangkatan!');
                    return;
                }

                document.querySelectorAll('.input-harga').forEach(inp => {
                    if (inp.value) inp.value = inp.value.replace(/\./g, '');
                });
            });

            togglePaketTour();
            calculateTotalDurasi();
        });
    </script>
@endpush
