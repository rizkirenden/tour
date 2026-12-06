@extends('layouts.app')

@section('title', 'Edit Keluarga / Kelompok - Arrum Tour')
@section('page-title', 'Edit Keluarga / Kelompok')

@section('breadcrumb')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <a href="{{ route('transaksional.keluarga.index') }}" class="text-gray-500 hover:text-yellow-600">Transaksional</a>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <a href="{{ route('transaksional.keluarga.index') }}" class="text-gray-500 hover:text-yellow-600">Keluarga /
            Kelompok</a>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <span class="text-gray-500 font-medium">Edit</span>
    </li>
@endsection

@php
    // Data awal: old() menang kalau validasi gagal, kalau tidak ambil dari database
    $initJamaahs = collect(old('jamaahs') ? array_values(old('jamaahs')) : $formData['jamaahs'])
        ->map(function ($j) {
            $j['upgrade_hotels'] = array_values($j['upgrade_hotels'] ?? []);
            return $j;
        })
        ->values()
        ->all();
    $initUpKlg = old('upgrade_hotels') ? array_values(old('upgrade_hotels')) : $formData['upgradeKeluarga'];
    $upKlg = collect($initUpKlg);

    $prefill = old('produk_paket')
        ? [
            'produk' => old('produk_paket'),
            'keberangkatan' => old('id_produk_keberangkatan'),
            'bulan_harga' => old('bulan_harga'),
            'tahun_harga' => old('tahun_harga'),
        ]
        : $formData['prefill'];

    $agentTerpilih = old('agent', $keluarga->agent);
    $agentAda = $agents->contains('name', $agentTerpilih);

    $hotelJs = $hotelOptions
        ->map(
            fn($h) => [
                'id_hotel' => $h->id_hotel,
                'nama_hotel' => $h->nama_hotel,
                'kota' => $h->kota,
                'bintang_text' => $h->bintang ? $h->bintang_text : '',
            ],
        )
        ->values();
@endphp

@section('content')
    <div class="mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h5 class="text-sm font-semibold text-gray-700">Form Edit Keluarga / Kelompok</h5>
                    <p class="text-xs text-gray-400 mt-0.5">Lengkapi data keluarga / kelompok dan jamaah</p>
                </div>
                <a href="{{ route('transaksional.keluarga.show', $keluarga->id_keluarga) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm font-medium">
                    <i class="fas fa-eye mr-2"></i> Lihat Detail
                </a>
            </div>

            <form action="{{ route('transaksional.keluarga.update', $keluarga->id_keluarga) }}" method="POST"
                id="keluargaForm" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="p-6 space-y-6">
                    {{-- Informasi Keluarga + Flow Produk --}}
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-users text-yellow-500 mr-2"></i> Informasi Keluarga / Kelompok
                        </h6>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Kode Keluarga / Kelompok</label>
                            <input type="text" value="{{ $keluarga->kode_keluarga }}" readonly
                                class="w-full md:w-1/2 px-4 py-2 border border-gray-200 rounded-xl bg-gray-100 text-sm cursor-not-allowed">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                    Nama Keluarga / Kelompok <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="nama_keluarga"
                                    value="{{ old('nama_keluarga', $keluarga->nama_keluarga) }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                    placeholder="Contoh: Keluarga Bapak Ahmad" required>
                                @error('nama_keluarga')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                    Produk Paket <span class="text-red-500">*</span>
                                </label>
                                <select name="produk_paket" id="produk_paket"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                    required>
                                    <option value="">-- Pilih Produk --</option>
                                    @foreach ($produkPakets as $produk)
                                        <option value="{{ $produk->nama_produk }}"
                                            {{ old('produk_paket', $keluarga->produk_paket) == $produk->nama_produk ? 'selected' : '' }}>
                                            {{ $produk->nama_produk }}{{ $produk->durasi_hari ? ' (' . $produk->durasi_hari . ' Hari)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('produk_paket')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div id="flowKeluargaError" class="hidden mt-3 bg-red-50 border border-red-200 rounded-xl p-3">
                            <p class="text-sm text-red-600 flex items-start">
                                <i class="fas fa-exclamation-triangle mt-0.5 mr-2"></i>
                                <span id="flowKeluargaErrorText">Lengkapi langkah produk & keberangkatan.</span>
                            </p>
                        </div>

                        <div class="mt-4 space-y-4">
                            <div id="stepBulan" class="border rounded-xl p-4 bg-white hidden">
                                <div class="flex items-center gap-2 mb-2">
                                    <span
                                        class="w-6 h-6 rounded-full bg-yellow-500 text-white text-xs flex items-center justify-center font-bold">2</span>
                                    <label class="font-semibold text-sm text-gray-700">Pilih Bulan Keberangkatan <span
                                            class="text-red-500">*</span></label>
                                </div>
                                <select id="bulan_keberangkatan_key"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm">
                                    <option value="">-- Pilih Bulan --</option>
                                </select>
                                <p id="loadingBulan" class="text-xs text-gray-500 mt-1 hidden"><i
                                        class="fas fa-spinner fa-spin mr-1"></i> Memuat bulan...</p>
                                <p id="emptyBulan" class="text-xs text-red-500 mt-1 hidden">Tidak ada bulan tersedia untuk
                                    produk ini.</p>
                            </div>

                            <div id="stepPeriodeHarga" class="border rounded-xl p-4 bg-white hidden">
                                <div class="flex items-center gap-2 mb-2">
                                    <span
                                        class="w-6 h-6 rounded-full bg-yellow-500 text-white text-xs flex items-center justify-center font-bold">3</span>
                                    <label class="font-semibold text-sm text-gray-700">Pilih Periode Harga <span
                                            class="text-red-500">*</span></label>
                                </div>
                                <select id="periode_harga_key"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm">
                                    <option value="">-- Pilih Periode Harga --</option>
                                </select>
                                <p id="loadingPeriode" class="text-xs text-gray-500 mt-1 hidden"><i
                                        class="fas fa-spinner fa-spin mr-1"></i> Memuat periode harga...</p>
                                <p id="emptyPeriode" class="text-xs text-red-500 mt-1 hidden">Tidak ada periode harga untuk
                                    keberangkatan ini.</p>
                            </div>

                            <div id="stepInfoJamaah"
                                class="border-2 border-dashed border-blue-300 rounded-xl p-4 bg-blue-50 hidden">
                                <div class="flex items-start gap-2">
                                    <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
                                    <div>
                                        <p class="text-sm font-semibold text-blue-700">Langkah Selanjutnya di Daftar Jamaah
                                        </p>
                                        <p class="text-xs text-blue-600 mt-1">
                                            Kota asal & harga dipilih <strong>per jamaah</strong> di bagian "Daftar Jamaah"
                                            di bawah.
                                            Setiap jamaah bisa punya kota asal berbeda, dan harga akan muncul otomatis
                                            setelah kota dipilih.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div id="placeholder-belum-pilih"
                                class="bg-gray-50 rounded-xl p-4 border border-gray-200 text-center">
                                <p class="text-sm text-gray-400"><i class="fas fa-info-circle mr-1"></i> Pilih produk paket
                                    terlebih dahulu</p>
                            </div>
                        </div>

                        <input type="hidden" name="bulan_keberangkatan" id="bulan_keberangkatan_hidden"
                            value="{{ old('bulan_keberangkatan', $keluarga->bulan_keberangkatan) }}">
                        <input type="hidden" name="tahun_keberangkatan" id="tahun_keberangkatan_hidden"
                            value="{{ old('tahun_keberangkatan', $keluarga->tahun_keberangkatan) }}">
                        <input type="hidden" name="bulan_harga" id="bulan_harga_hidden"
                            value="{{ old('bulan_harga', $keluarga->bulan_harga) }}">
                        <input type="hidden" name="tahun_harga" id="tahun_harga_hidden"
                            value="{{ old('tahun_harga', $keluarga->tahun_harga) }}">
                        <input type="hidden" name="id_produk_keberangkatan" id="id_produk_keberangkatan_hidden"
                            value="{{ old('id_produk_keberangkatan', $keluarga->id_produk_keberangkatan) }}">
                        <input type="hidden" name="id_produk_harga_bulanan" id="id_produk_harga_bulanan_hidden"
                            value="{{ old('id_produk_harga_bulanan', $keluarga->id_produk_harga_bulanan) }}">
                    </div>

                    {{-- Agent --}}
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-handshake text-yellow-500 mr-2"></i> Agent
                        </h6>
                        <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Agent</label>
                                    <select name="agent" id="agent"
                                        class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm">
                                        <option value="">-- Tanpa Agent --</option>
                                        @if ($agentTerpilih && !$agentAda)
                                            <option value="{{ $agentTerpilih }}" selected>{{ $agentTerpilih }} (belum
                                                terdaftar di master)</option>
                                        @endif
                                        @foreach ($agents as $agent)
                                            <option value="{{ $agent->name }}"
                                                {{ $agentTerpilih == $agent->name ? 'selected' : '' }}>
                                                {{ $agent->name }}{{ $agent->phone ? ' - ' . $agent->phone : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('agent')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                    @if ($agentTerpilih && !$agentAda)
                                        <p class="text-xs text-amber-600 mt-1">
                                            <i class="fas fa-exclamation-triangle mr-1"></i>
                                            Agent ini belum ada di master data. Daftarkan di menu Master Data → Agent.
                                        </p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Fee Agent Total
                                        Keluarga</label>
                                    <div class="relative">
                                        <span
                                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Rp</span>
                                        <input type="text" name="fee_agent" id="fee_agent"
                                            value="{{ old('fee_agent', number_format((int) $keluarga->fee_agent, 0, ',', '.')) }}"
                                            class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl text-sm"
                                            placeholder="0" oninput="formatRupiah(this); updateFeeAgentPerJamaah();"
                                            onfocus="handleZeroFocus(this)" onblur="handleZeroBlur(this)">
                                    </div>
                                    @error('fee_agent')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div id="feeAgentPerJamaahInfo"
                                class="mt-3 bg-white rounded-lg p-3 border border-blue-200 hidden">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2 text-sm">
                                    <div>
                                        <span class="text-gray-500 text-xs">Total Fee Agent</span>
                                        <p class="font-bold text-blue-700" id="infoTotalFeeAgent">Rp 0</p>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 text-xs">Jumlah Jamaah</span>
                                        <p class="font-bold text-blue-700" id="infoJumlahJamaahFee">0</p>
                                    </div>
                                    <div>
                                        <span class="text-gray-500 text-xs">Fee per Orang</span>
                                        <p class="font-bold text-green-700" id="infoFeeAgentPerOrang">Rp 0</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Diskon --}}
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-tags text-yellow-500 mr-2"></i> Diskon
                            <span class="ml-2 text-xs text-gray-400">(total kelompok, dibagi rata per jamaah)</span>
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Pilih Diskon</label>
                                <select name="id_diskon" id="id_diskon"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm">
                                    <option value="">-- Tanpa Diskon --</option>
                                    @foreach ($diskons as $diskon)
                                        <option value="{{ $diskon->id_diskon }}"
                                            data-nilai="{{ $diskon->nilai_diskon }}"
                                            {{ old('id_diskon', $keluarga->id_diskon) == $diskon->id_diskon ? 'selected' : '' }}>
                                            {{ $diskon->nama_diskon }} (-{{ $diskon->nilai_diskon_formatted }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Keterangan Diskon</label>
                                <input type="text" name="keterangan_diskon"
                                    value="{{ old('keterangan_diskon', $keluarga->keterangan_diskon) }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm"
                                    placeholder="Catatan diskon (opsional)">
                            </div>
                        </div>

                        <div id="infoDiskonContainer"
                            class="mt-3 bg-green-50 rounded-xl p-3 border border-green-200 hidden">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-2 text-sm">
                                <div>
                                    <span class="text-gray-500 text-xs">Total Diskon Kelompok</span>
                                    <p class="font-bold text-rose-700" id="infoTotalDiskon">Rp 0</p>
                                </div>
                                <div>
                                    <span class="text-gray-500 text-xs">Jumlah Jamaah</span>
                                    <p class="font-bold text-blue-700" id="infoJumlahJamaah">0</p>
                                </div>
                                <div>
                                    <span class="text-gray-500 text-xs">Diskon per Orang</span>
                                    <p class="font-bold text-green-700" id="infoDiskonPerOrang">Rp 0</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Upgrade Hotel Keluarga --}}
                    <div class="border-b border-gray-200 pb-4">
                        <div class="flex items-center justify-between mb-2">
                            <h6 class="text-sm font-semibold text-gray-700 flex items-center">
                                <i class="fas fa-hotel text-orange-500 mr-2"></i>
                                Upgrade Hotel & Kamar Keluarga
                                <span class="ml-2 text-xs text-gray-400 font-normal">(opsional · dibagi rata ke semua
                                    jamaah)</span>
                            </h6>
                            <button type="button" onclick="toggleUpgradeKeluarga()"
                                class="text-xs text-blue-500 hover:text-blue-700 font-medium">
                                <i class="fas fa-plus mr-1"></i> Atur Hotel
                            </button>
                        </div>

                        <div id="upgradeKeluargaContainer"
                            class="{{ $upKlg->count() > 0 ? '' : 'hidden' }} bg-orange-50 rounded-lg p-3 border border-orange-200">
                            <p class="text-xs text-orange-700 mb-2">
                                <i class="fas fa-info-circle mr-1"></i>
                                Biaya upgrade ini akan <strong>dibagi rata</strong> ke seluruh jamaah dalam keluarga.
                            </p>

                            <div class="max-h-64 overflow-y-auto border border-gray-200 rounded-lg bg-white p-2 space-y-2">
                                @foreach ($hotelOptions as $hotel)
                                    @php $isCheckedKlg = $upKlg->where('id_hotel', $hotel->id_hotel)->count() > 0; @endphp
                                    <div class="hotel-upgrade-item border border-gray-200 rounded-lg"
                                        data-hotel-id="{{ $hotel->id_hotel }}" data-scope="keluarga">
                                        <label
                                            class="flex items-center gap-2 p-2 cursor-pointer hover:bg-gray-50 rounded-t-lg">
                                            <input type="checkbox"
                                                class="upgrade-hotel-checkbox w-4 h-4 text-orange-500 border-gray-300 rounded focus:ring-orange-500"
                                                data-hotel-id="{{ $hotel->id_hotel }}" data-scope="keluarga"
                                                onchange="toggleHotelDetailKeluarga({{ $hotel->id_hotel }})"
                                                {{ $isCheckedKlg ? 'checked' : '' }}>
                                            <div class="flex-1">
                                                <p class="text-sm font-medium text-gray-700">{{ $hotel->nama_hotel }}</p>
                                                <p class="text-xs text-gray-500">
                                                    <i class="fas fa-map-marker-alt mr-1"></i>
                                                    {{ $hotel->kota ?? '-' }}
                                                    @if ($hotel->bintang)
                                                        · {{ $hotel->bintang_text }}
                                                    @endif
                                                </p>
                                            </div>
                                        </label>

                                        <div id="hotelDetailContainer-keluarga-{{ $hotel->id_hotel }}"
                                            class="{{ $isCheckedKlg ? '' : 'hidden' }} border-t border-gray-100 p-2 space-y-2">
                                            <div class="text-xs text-gray-400 text-center py-2">
                                                <i class="fas fa-spinner fa-spin mr-1"></i> Memuat tipe kamar...
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div
                                class="mt-2 flex items-center justify-between bg-white rounded-lg border border-orange-200 px-3 py-2">
                                <span class="text-xs font-medium text-gray-700">
                                    <i class="fas fa-calculator mr-1 text-orange-500"></i> Total Upgrade Keluarga:
                                </span>
                                <span id="totalUpgradeKeluarga" class="text-sm font-bold text-orange-600">Rp 0</span>
                            </div>
                            <div class="mt-1 text-xs text-gray-500 text-right">
                                Per Jamaah: <span id="perJamaahUpgradeKeluarga" class="font-medium text-orange-600">Rp
                                    0</span>
                            </div>
                        </div>
                    </div>

                    {{-- Daftar Jamaah --}}
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <h6 class="text-sm font-semibold text-gray-700 flex items-center">
                                <i class="fas fa-user text-yellow-500 mr-2"></i> Daftar Jamaah
                                <span class="ml-2 text-xs text-gray-400">(minimal 1 jamaah)</span>
                                <span class="ml-2 text-xs text-red-500 font-normal">(semua wajib diisi)</span>
                            </h6>
                        </div>

                        <div id="jamaahError" class="hidden mb-3 bg-red-50 border border-red-200 rounded-xl p-3">
                            <p class="text-sm text-red-600 flex items-start">
                                <i class="fas fa-exclamation-triangle mt-0.5 mr-2"></i>
                                <span id="jamaahErrorText">Lengkapi semua data jamaah yang wajib diisi.</span>
                            </p>
                        </div>

                        <div id="jamaahContainer"></div>

                        <div class="mt-4 flex justify-center">
                            <button type="button" onclick="addJamaah()"
                                class="inline-flex items-center px-6 py-2.5 bg-green-500 text-white rounded-lg hover:bg-green-600 transition text-sm font-medium shadow-sm">
                                <i class="fas fa-plus mr-2"></i> Tambah Jamaah
                            </button>
                        </div>
                    </div>

                    {{-- Catatan --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Catatan Tambahan</label>
                        <textarea name="catatan_tambahan" rows="2" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm">{{ old('catatan_tambahan', $keluarga->catatan_tambahan) }}</textarea>
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center justify-end gap-3 pt-4">
                        <a href="{{ route('transaksional.keluarga.index') }}"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 text-sm font-medium">Batal</a>
                        <button type="submit" id="btnSubmit"
                            class="px-4 py-2 bg-yellow-500 text-white rounded-xl hover:bg-yellow-600 text-sm font-medium">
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
        /* ============================================================
         * DATA DARI SERVER
         * ============================================================ */
        var SERVER = {
            hotelOptions: @json($hotelJs),
            hubunganOptions: @json($hubunganOptions),
        };
        var PRE_FILL = @json($prefill);
        var INIT_JAMAAHS = @json($initJamaahs);
        var INIT_UP_KLG = @json($initUpKlg);

        var URL_BULAN = "{{ route('transaksional.keluarga.flow.bulan') }}";
        var URL_PERIODE = "{{ route('transaksional.keluarga.flow.periode-harga') }}";
        var URL_KOTA = "{{ route('transaksional.keluarga.flow.kota') }}";
        var URL_HARGA = "{{ route('transaksional.keluarga.flow.harga') }}";
        var URL_KAMARS = "{{ url('/transaksional/keluarga/get-kamars-by-hotel') }}";

        var JAMAAH_INDEX = 0;

        var flowSelectedProduk = '';
        var flowSelectedKeberangkatanId = '';
        var flowSelectedBulanLabel = '';
        var flowSelectedPeriodeKey = '';
        var flowSelectedPeriodeLabel = '';
        var flowKotaList = [];

        /* ============================================================
         * HELPER
         * ============================================================ */
        function esc(v) {
            return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/"/g, '&quot;')
                .replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        function toNum(v) {
            return parseInt(String(v == null ? '' : v).replace(/\D/g, '')) || 0;
        }

        function rp(n) {
            return 'Rp ' + (parseInt(n) || 0).toLocaleString('id-ID');
        }

        function formatRupiah(el) {
            var raw = el.value.replace(/[^,\d]/g, '');
            if (raw === '') {
                el.value = '';
                return;
            }
            raw = raw.replace(/^0+(?=\d)/, '');
            el.value = raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function handleZeroFocus(el) {
            if (el.value === '0' || el.value === '0.000' || el.value === '') el.value = '';
        }

        function handleZeroBlur(el) {
            if (el.value === '' || el.value === '0') el.value = '0';
            formatRupiah(el);
        }

        function formatRupiahKamar(input) {
            var v = input.value.replace(/[^,\d]/g, '').replace(/^Rp\s*/, '').replace(/\./g, '');
            if (v === '' || isNaN(v)) v = '0';
            input.value = 'Rp ' + parseInt(v).toLocaleString('id-ID');
        }

        /* ============================================================
         * VALIDASI
         * ============================================================ */
        function validateFlowKeluarga() {
            var errorBox = document.getElementById('flowKeluargaError');
            var errorText = document.getElementById('flowKeluargaErrorText');
            var missing = [];
            if (!flowSelectedProduk) missing.push('Produk');
            if (!flowSelectedKeberangkatanId) missing.push('Bulan Keberangkatan');
            if (!flowSelectedPeriodeKey) missing.push('Periode Harga');
            if (missing.length > 0) {
                errorText.textContent = 'Lengkapi langkah: ' + missing.join(', ') + '.';
                errorBox.classList.remove('hidden');
                var el = document.getElementById('produk_paket');
                if (el) el.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                return false;
            }
            errorBox.classList.add('hidden');
            return true;
        }

        function validateJamaah() {
            var rows = document.querySelectorAll('.jamaah-row');
            var missing = [];
            var firstInvalid = null;
            var labels = {
                nama_lengkap: 'Nama Lengkap',
                nik: 'NIK',
                nama_ayah: 'Nama Ayah',
                pekerjaan: 'Pekerjaan',
                jenis_kelamin: 'Jenis Kelamin',
                status_kawin: 'Status Kawin',
                wa: 'WhatsApp',
                tempat_lahir: 'Tempat Lahir',
                kota_asal: 'Kota Asal'
            };

            rows.forEach(function(row, idx) {
                row.querySelectorAll('.wajib-jamaah').forEach(function(f) {
                    if (!(f.value || '').trim()) {
                        f.classList.add('border-red-500', 'ring-2', 'ring-red-300');
                        f.classList.remove('border-gray-200');
                        var key = f.name.replace(/jamaahs\[\d+\]\[|\]/g, '');
                        missing.push('Jamaah #' + (idx + 1) + ' - ' + (labels[key] || key));
                        if (!firstInvalid) firstInvalid = f;
                    } else {
                        f.classList.remove('border-red-500', 'ring-2', 'ring-red-300');
                        f.classList.add('border-gray-200');
                    }
                });

                var kotaSel = row.querySelector('.kota-asal-select');
                var hargaInput = row.querySelector('input[name$="[harga]"]');
                var idKebInput = row.querySelector('input[name$="[id_keberangkatan]"]');
                if (kotaSel && kotaSel.value && (!hargaInput || !hargaInput.value || hargaInput.value === '0')) {
                    missing.push('Jamaah #' + (idx + 1) + ' - Harga belum termuat (pilih ulang kota asal)');
                }
                if (kotaSel && kotaSel.value && (!idKebInput || !idKebInput.value)) {
                    missing.push('Jamaah #' + (idx + 1) + ' - ID Keberangkatan belum termuat');
                }
                if (row.dataset.full === '1') {
                    missing.push('Jamaah #' + (idx + 1) + ' - Kuota penuh');
                }
            });

            var errBox = document.getElementById('jamaahError');
            var errText = document.getElementById('jamaahErrorText');
            if (missing.length > 0) {
                errText.textContent = 'Data jamaah belum lengkap: ' + missing.slice(0, 5).join(', ') +
                    (missing.length > 5 ? ' dan ' + (missing.length - 5) + ' lainnya.' : '.');
                errBox.classList.remove('hidden');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    firstInvalid.focus();
                }
                return false;
            }
            errBox.classList.add('hidden');
            return true;
        }

        /* ============================================================
         * FEE AGENT & DISKON
         * ============================================================ */
        function updateFeeAgentPerJamaah() {
            var input = document.getElementById('fee_agent');
            var container = document.getElementById('feeAgentPerJamaahInfo');
            if (!input) return;
            var total = toNum(input.value);
            var jumlah = document.querySelectorAll('.jamaah-row').length;
            var per = jumlah > 0 ? Math.round(total / jumlah) : 0;
            if (total > 0 && jumlah > 0) {
                container.classList.remove('hidden');
                document.getElementById('infoTotalFeeAgent').textContent = rp(total);
                document.getElementById('infoJumlahJamaahFee').textContent = jumlah + ' orang';
                document.getElementById('infoFeeAgentPerOrang').textContent = rp(per);
            } else {
                container.classList.add('hidden');
            }
        }

        function hitungDiskonKelompok() {
            var sel = document.getElementById('id_diskon');
            if (!sel) return;
            var container = document.getElementById('infoDiskonContainer');
            var opt = sel.options[sel.selectedIndex];
            var total = parseInt((opt && opt.dataset.nilai) || 0);
            var jumlah = document.querySelectorAll('.jamaah-row').length;
            var per = jumlah > 0 ? Math.round(total / jumlah) : 0;
            if (total > 0 && jumlah > 0) {
                container.classList.remove('hidden');
                document.getElementById('infoTotalDiskon').textContent = rp(total);
                document.getElementById('infoJumlahJamaah').textContent = jumlah + ' orang';
                document.getElementById('infoDiskonPerOrang').textContent = rp(per);
            } else {
                container.classList.add('hidden');
            }
        }

        /* ============================================================
         * PASSPORT
         * ============================================================ */
        function setPembuatanPassport(index, value) {
            var hidden = document.getElementById('is_pembuatan_passport-' + index);
            var btnYa = document.getElementById('btnYa-' + index);
            var btnTidak = document.getElementById('btnTidak-' + index);
            var container = document.getElementById('feePetugasContainer-' + index);
            var petugasInput = document.getElementById('pendampingan_fee_petugas-' + index);
            if (!hidden || !btnYa || !btnTidak) return;
            hidden.value = value;
            if (value === 1) {
                btnYa.className = 'px-6 py-2 text-sm font-medium bg-green-500 text-white transition-colors';
                btnTidak.className =
                    'px-6 py-2 text-sm font-medium bg-white text-gray-600 hover:bg-gray-50 transition-colors border-l border-gray-300';
                if (container) container.classList.remove('hidden');
            } else {
                btnYa.className = 'px-6 py-2 text-sm font-medium bg-white text-gray-600 hover:bg-gray-50 transition-colors';
                btnTidak.className =
                    'px-6 py-2 text-sm font-medium bg-red-500 text-white transition-colors border-l border-gray-300';
                if (container) container.classList.add('hidden');
                if (petugasInput) petugasInput.value = '0';
            }
            updateTotalPendampingan(index);
        }

        function updateTotalPendampingan(index) {
            var feeInput = document.querySelector('input[name="jamaahs[' + index + '][pendampingan_fee]"]');
            var petugasInput = document.getElementById('pendampingan_fee_petugas-' + index);
            var totalSpan = document.getElementById('total-pendampingan-' + index);
            var hidden = document.getElementById('is_pembuatan_passport-' + index);
            if (feeInput && totalSpan) {
                var fee = toNum(feeInput.value);
                var petugas = (hidden && hidden.value === '1' && petugasInput) ? toNum(petugasInput.value) : 0;
                totalSpan.textContent = rp(fee + petugas);
            }
        }

        /* ============================================================
         * FLOW: Produk -> Bulan -> Periode Harga
         * ============================================================ */
        function onFlowProdukChange(fromInit) {
            var produk = document.getElementById('produk_paket');
            flowSelectedProduk = produk ? produk.value : '';
            flowSelectedKeberangkatanId = '';
            flowSelectedBulanLabel = '';
            flowSelectedPeriodeKey = '';
            flowSelectedPeriodeLabel = '';
            flowKotaList = [];

            var stepBulan = document.getElementById('stepBulan');
            var stepPeriode = document.getElementById('stepPeriodeHarga');
            var stepInfo = document.getElementById('stepInfoJamaah');
            var placeholder = document.getElementById('placeholder-belum-pilih');
            var bulanSelect = document.getElementById('bulan_keberangkatan_key');
            var periodeSelect = document.getElementById('periode_harga_key');
            var emptyBulan = document.getElementById('emptyBulan');
            var loadingBulan = document.getElementById('loadingBulan');

            if (stepPeriode) stepPeriode.classList.add('hidden');
            if (stepInfo) stepInfo.classList.add('hidden');
            if (periodeSelect) periodeSelect.innerHTML = '<option value="">-- Pilih Periode Harga --</option>';
            refreshAllJamaahKota();

            if (!flowSelectedProduk) {
                if (stepBulan) stepBulan.classList.add('hidden');
                if (placeholder) placeholder.classList.remove('hidden');
                return;
            }

            if (placeholder) placeholder.classList.add('hidden');
            if (stepBulan) stepBulan.classList.remove('hidden');
            if (bulanSelect) bulanSelect.innerHTML = '<option value="">-- Pilih Bulan --</option>';
            if (emptyBulan) emptyBulan.classList.add('hidden');
            if (loadingBulan) loadingBulan.classList.remove('hidden');

            fetch(URL_BULAN + '?produk_paket=' + encodeURIComponent(flowSelectedProduk))
                .then(function(r) {
                    return r.json();
                })
                .then(function(json) {
                    if (loadingBulan) loadingBulan.classList.add('hidden');
                    var list = json.data || [];
                    if (bulanSelect) {
                        bulanSelect.innerHTML = '<option value="">-- Pilih Bulan --</option>';
                        list.forEach(function(b) {
                            var o = document.createElement('option');
                            o.value = b.id;
                            o.textContent = b.label;
                            o.dataset.bulan = b.bulan;
                            o.dataset.tahun = b.tahun;
                            o.dataset.label = b.label;
                            bulanSelect.appendChild(o);
                        });
                    }
                    if (list.length === 0 && emptyBulan) emptyBulan.classList.remove('hidden');

                    if (fromInit === true && PRE_FILL && PRE_FILL.keberangkatan && bulanSelect) {
                        var found = list.find(function(b) {
                            return parseInt(b.id) === parseInt(PRE_FILL.keberangkatan);
                        });
                        if (found) {
                            bulanSelect.value = found.id;
                            onFlowBulanChange(true);
                        }
                    }
                })
                .catch(function(err) {
                    console.error(err);
                    if (loadingBulan) loadingBulan.classList.add('hidden');
                });
        }

        function onFlowBulanChange(fromInit) {
            var sel = document.getElementById('bulan_keberangkatan_key');
            var opt = sel ? sel.options[sel.selectedIndex] : null;
            flowSelectedKeberangkatanId = sel ? sel.value : '';
            flowSelectedBulanLabel = opt ? (opt.dataset.label || opt.textContent) : '';
            flowSelectedPeriodeKey = '';
            flowSelectedPeriodeLabel = '';
            flowKotaList = [];

            var stepPeriode = document.getElementById('stepPeriodeHarga');
            var stepInfo = document.getElementById('stepInfoJamaah');
            var periodeSelect = document.getElementById('periode_harga_key');
            var loadingPeriode = document.getElementById('loadingPeriode');
            var emptyPeriode = document.getElementById('emptyPeriode');

            if (stepInfo) stepInfo.classList.add('hidden');
            refreshAllJamaahKota();

            if (!flowSelectedKeberangkatanId) {
                if (stepPeriode) stepPeriode.classList.add('hidden');
                return;
            }

            if (stepPeriode) stepPeriode.classList.remove('hidden');
            if (periodeSelect) periodeSelect.innerHTML = '<option value="">-- Pilih Periode Harga --</option>';
            if (emptyPeriode) emptyPeriode.classList.add('hidden');
            if (loadingPeriode) loadingPeriode.classList.remove('hidden');

            fetch(URL_PERIODE + '?keberangkatan_id=' + encodeURIComponent(flowSelectedKeberangkatanId))
                .then(function(r) {
                    return r.json();
                })
                .then(function(json) {
                    if (loadingPeriode) loadingPeriode.classList.add('hidden');
                    var list = json.data || [];
                    if (periodeSelect) {
                        periodeSelect.innerHTML = '<option value="">-- Pilih Periode Harga --</option>';
                        list.forEach(function(p) {
                            var o = document.createElement('option');
                            o.value = p.bulan + '-' + p.tahun;
                            o.textContent = p.label;
                            o.dataset.bulan = p.bulan;
                            o.dataset.tahun = p.tahun;
                            o.dataset.label = p.label;
                            periodeSelect.appendChild(o);
                        });
                    }
                    if (list.length === 0 && emptyPeriode) emptyPeriode.classList.remove('hidden');

                    if (fromInit === true && PRE_FILL && PRE_FILL.bulan_harga && PRE_FILL.tahun_harga &&
                        periodeSelect) {
                        var key = parseInt(PRE_FILL.bulan_harga) + '-' + parseInt(PRE_FILL.tahun_harga);
                        var found = list.find(function(p) {
                            return (p.bulan + '-' + p.tahun) === key;
                        });
                        if (found) {
                            periodeSelect.value = key;
                            onFlowPeriodeChange();
                        }
                    }
                })
                .catch(function(err) {
                    console.error(err);
                    if (loadingPeriode) loadingPeriode.classList.add('hidden');
                });
        }

        function onFlowPeriodeChange() {
            var sel = document.getElementById('periode_harga_key');
            var opt = sel ? sel.options[sel.selectedIndex] : null;
            flowSelectedPeriodeKey = sel ? sel.value : '';
            flowSelectedPeriodeLabel = opt ? (opt.dataset.label || opt.textContent) : '';
            flowKotaList = [];

            var stepInfo = document.getElementById('stepInfoJamaah');

            if (!flowSelectedPeriodeKey) {
                if (stepInfo) stepInfo.classList.add('hidden');
                refreshAllJamaahKota();
                return;
            }

            var bulanSel = document.getElementById('bulan_keberangkatan_key');
            var bulanOpt = bulanSel ? bulanSel.options[bulanSel.selectedIndex] : null;

            document.getElementById('bulan_keberangkatan_hidden').value = bulanOpt ? bulanOpt.dataset.bulan : '';
            document.getElementById('tahun_keberangkatan_hidden').value = bulanOpt ? bulanOpt.dataset.tahun : '';
            document.getElementById('bulan_harga_hidden').value = opt ? opt.dataset.bulan : '';
            document.getElementById('tahun_harga_hidden').value = opt ? opt.dataset.tahun : '';
            document.getElementById('id_produk_keberangkatan_hidden').value = flowSelectedKeberangkatanId;

            if (stepInfo) stepInfo.classList.remove('hidden');

            var params = new URLSearchParams({
                keberangkatan_id: flowSelectedKeberangkatanId,
                bulan_harga: opt ? opt.dataset.bulan : '',
                tahun_harga: opt ? opt.dataset.tahun : ''
            });

            fetch(URL_KOTA + '?' + params.toString())
                .then(function(r) {
                    return r.json();
                })
                .then(function(json) {
                    flowKotaList = json.data || [];
                    refreshAllJamaahKota();
                })
                .catch(function(err) {
                    console.error(err);
                    flowKotaList = [];
                    refreshAllJamaahKota();
                });
        }

        /* ============================================================
         * KOTA ASAL & HARGA PER JAMAAH
         * ============================================================ */
        function fillKotaSelect(sel) {
            var pending = sel.dataset.pending || '';
            var prev = sel.options[sel.selectedIndex];
            var prevNama = (prev && prev.dataset && prev.dataset.nama) || '';
            var want = pending || prevNama;

            if (!flowSelectedPeriodeKey) {
                sel.innerHTML = '<option value="">-- Pilih Produk, Bulan & Periode Harga di atas dulu --</option>';
                if (want) sel.dataset.pending = want;
                return;
            }

            sel.innerHTML = '<option value="">-- Pilih Kota Asal --</option>';
            flowKotaList.forEach(function(k) {
                var o = document.createElement('option');
                o.value = k.id_kota;
                o.textContent = k.nama_kota + (k.bandara ? ' (' + k.bandara + ')' : '');
                o.dataset.nama = k.nama_kota;
                o.dataset.pulau = k.pulau || '';
                o.dataset.bandara = k.bandara || '';
                sel.appendChild(o);
            });
            if (flowKotaList.length === 0) {
                sel.innerHTML = '<option value="">-- Tidak ada kota tersedia --</option>';
            }

            if (want) {
                for (var i = 0; i < sel.options.length; i++) {
                    var o2 = sel.options[i];
                    if (o2.value === String(want) || o2.dataset.nama === want) {
                        sel.value = o2.value;
                        break;
                    }
                }
            }
            sel.dataset.pending = '';
        }

        function refreshAllJamaahKota() {
            document.querySelectorAll('.kota-asal-select').forEach(function(sel) {
                var idx = parseInt(sel.getAttribute('data-jamaah-index'));
                fillKotaSelect(sel);
                if (isNaN(idx)) return;
                if (sel.value) onJamaahKotaChange(idx);
                else clearHargaJamaah(idx);
            });
        }

        function clearHargaJamaah(index) {
            var box = document.getElementById('harga-jamaah-' + index);
            if (box) box.innerHTML = '<p class="text-xs text-gray-400 italic">Pilih kota asal untuk melihat harga</p>';
            resetHargaHidden(index);
        }

        function onJamaahKotaChange(index) {
            var sel = document.querySelector('select[name="jamaahs[' + index + '][kota_asal]"]');
            if (!sel) return;
            var opt = sel.options[sel.selectedIndex];
            var row = sel.closest('.jamaah-row');
            if (row) {
                var pulau = row.querySelector('input[name$="[pulau]"]');
                var bandara = row.querySelector('input[name$="[bandara_keberangkatan]"]');
                if (pulau) pulau.value = (opt && opt.dataset.pulau) || '';
                if (bandara) bandara.value = (opt && opt.dataset.bandara) || '';
            }
            loadHargaJamaah(index);
        }

        function loadHargaJamaah(index) {
            var hargaBox = document.getElementById('harga-jamaah-' + index);
            var kotaSel = document.querySelector('select[name="jamaahs[' + index + '][kota_asal]"]');
            if (!hargaBox || !kotaSel) return;

            var kotaId = kotaSel.value;
            if (!kotaId) {
                clearHargaJamaah(index);
                return;
            }

            if (!flowSelectedKeberangkatanId || !flowSelectedPeriodeKey) {
                hargaBox.innerHTML =
                    '<p class="text-xs text-amber-600"><i class="fas fa-exclamation-triangle mr-1"></i> Pilih Produk, Bulan & Periode Harga di atas terlebih dahulu</p>';
                return;
            }

            hargaBox.innerHTML =
                '<p class="text-xs text-gray-500"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat harga...</p>';

            var periodeSel = document.getElementById('periode_harga_key');
            var periodeOpt = periodeSel ? periodeSel.options[periodeSel.selectedIndex] : null;

            var params = new URLSearchParams({
                keberangkatan_id: flowSelectedKeberangkatanId,
                kota_asal_id: kotaId,
                bulan_harga: periodeOpt ? periodeOpt.dataset.bulan : '',
                tahun_harga: periodeOpt ? periodeOpt.dataset.tahun : ''
            });

            fetch(URL_HARGA + '?' + params.toString())
                .then(function(r) {
                    return r.json();
                })
                .then(function(json) {
                    if (!json || !json.success) {
                        hargaBox.innerHTML =
                            '<p class="text-xs text-red-600"><i class="fas fa-times-circle mr-1"></i> ' +
                            esc(json && json.error ? json.error : 'Harga tidak tersedia untuk kota ini.') + '</p>';
                        resetHargaHidden(index);
                        return;
                    }
                    renderHargaJamaah(index, json);
                })
                .catch(function(err) {
                    console.error(err);
                    hargaBox.innerHTML =
                        '<p class="text-xs text-red-600"><i class="fas fa-times-circle mr-1"></i> Gagal memuat harga.</p>';
                    resetHargaHidden(index);
                });
        }

        function setRowHidden(index, name, value) {
            var row = document.getElementById('jamaah-row-' + index);
            if (!row) return;
            var el = row.querySelector('input[name="jamaahs[' + index + '][' + name + ']"]');
            if (!el) {
                el = document.createElement('input');
                el.type = 'hidden';
                el.name = 'jamaahs[' + index + '][' + name + ']';
                row.appendChild(el);
            }
            el.value = value;
        }

        function renderHargaJamaah(index, data) {
            var hargaBox = document.getElementById('harga-jamaah-' + index);
            if (!hargaBox) return;
            var hb = data.harga_bulanan || {};
            var kuotaHtml = hb.is_unlimited ?
                '<span class="text-xs text-green-600">Kuota unlimited</span>' :
                '<span class="text-xs text-gray-500">Sisa kuota: ' + (hb.sisa_kuota >= 0 ? hb.sisa_kuota : '-') + '</span>';
            var fullHtml = hb.is_full ? '<span class="text-xs text-red-600 font-semibold">⚠ Kuota penuh</span>' : '';

            hargaBox.innerHTML =
                '<div class="flex items-center justify-between bg-yellow-50 border border-yellow-200 rounded-lg px-3 py-2">' +
                '<div class="flex flex-col"><span class="text-[10px] text-gray-500 uppercase tracking-wide">Harga / Pax</span>' +
                '<span class="text-base font-bold text-yellow-700">' + esc(hb.harga_formatted || 'Rp 0') + '</span></div>' +
                '<div class="flex flex-col items-end gap-1">' + kuotaHtml + fullHtml + '</div></div>';

            var row = document.getElementById('jamaah-row-' + index);
            if (row) row.dataset.full = hb.is_full ? '1' : '0';

            setRowHidden(index, 'harga', hb.harga || 0);
            setRowHidden(index, 'id_produk_harga_bulanan', hb.id || '');
            setRowHidden(index, 'bulan_harga', hb.bulan || '');
            setRowHidden(index, 'tahun_harga', hb.tahun || '');
            setRowHidden(index, 'id_produk_keberangkatan', data.keberangkatan ? data.keberangkatan.id : '');
            setRowHidden(index, 'id_keberangkatan', data.keberangkatan ? data.keberangkatan.id : '');
        }

        function resetHargaHidden(index) {
            var row = document.getElementById('jamaah-row-' + index);
            if (!row) return;
            row.dataset.full = '0';
            ['harga', 'id_produk_harga_bulanan', 'bulan_harga', 'tahun_harga',
                'id_produk_keberangkatan', 'id_keberangkatan'
            ].forEach(function(n) {
                var el = row.querySelector('input[name="jamaahs[' + index + '][' + n + ']"]');
                if (el) el.value = '';
            });
        }

        /* ============================================================
         * UPGRADE HOTEL (KELUARGA & JAMAAH)
         * ============================================================ */
        function toggleUpgradeKeluarga() {
            document.getElementById('upgradeKeluargaContainer').classList.toggle('hidden');
        }

        function toggleHotelDetailKeluarga(hotelId) {
            var cb = document.querySelector('.upgrade-hotel-checkbox[data-scope="keluarga"][data-hotel-id="' + hotelId +
                '"]');
            var container = document.getElementById('hotelDetailContainer-keluarga-' + hotelId);
            if (!cb || !container) return;
            if (cb.checked) {
                container.classList.remove('hidden');
                loadKamars('keluarga', hotelId, container, []);
            } else {
                container.classList.add('hidden');
                container.innerHTML =
                    '<div class="text-xs text-gray-400 text-center py-2">Pilih hotel untuk memuat kamar</div>';
                removeUpgradeHidden('keluarga', hotelId);
                updateTotalUpgradeKeluarga();
            }
        }

        function updateTotalUpgradeKeluarga() {
            var container = document.getElementById('upgradeKeluargaContainer');
            if (!container) return;
            var jumlah = document.querySelectorAll('.jamaah-row').length;
            container.querySelectorAll('.kamar-jumlah-pax').forEach(function(inp) {
                inp.value = jumlah;
            });

            var total = 0;
            container.querySelectorAll('.hotel-upgrade-item').forEach(function(h) {
                var cb = h.querySelector('.upgrade-hotel-checkbox');
                if (!cb || !cb.checked) return;
                var hid = h.dataset.hotelId;
                var detail = document.getElementById('hotelDetailContainer-keluarga-' + hid);
                if (detail && detail.querySelector('.kamar-item')) updateHidden('keluarga', hid, detail);

                var sub = 0;
                h.querySelectorAll('.kamar-item').forEach(function(item) {
                    sub += hitungSubtotal(item, jumlah);
                });
                var subEl = container.querySelector('.subtotal-hotel-keluarga-' + hid);
                if (subEl) subEl.textContent = rp(sub);
                total += sub;
            });

            var totalEl = document.getElementById('totalUpgradeKeluarga');
            if (totalEl) totalEl.textContent = rp(total);
            var per = jumlah > 0 ? Math.round(total / jumlah) : 0;
            var perEl = document.getElementById('perJamaahUpgradeKeluarga');
            if (perEl) perEl.textContent = rp(per);
        }

        function toggleUpgradeJamaah(index) {
            var c = document.getElementById('upgradeJamaahContainer-' + index);
            if (c) c.classList.toggle('hidden');
        }

        function toggleHotelDetailJamaah(jamaahIndex, hotelId) {
            var cb = document.querySelector('.upgrade-hotel-checkbox[data-scope="jamaah-' + jamaahIndex +
                '"][data-hotel-id="' + hotelId + '"]');
            var container = document.getElementById('hotelDetailContainer-' + jamaahIndex + '-' + hotelId);
            if (!cb || !container) return;
            if (cb.checked) {
                container.classList.remove('hidden');
                loadKamars('jamaah-' + jamaahIndex, hotelId, container, []);
            } else {
                container.classList.add('hidden');
                container.innerHTML =
                    '<div class="text-xs text-gray-400 text-center py-2">Pilih hotel untuk memuat kamar</div>';
                removeUpgradeHidden('jamaah-' + jamaahIndex, hotelId);
                updateTotalUpgradeJamaah(jamaahIndex);
            }
        }

        function updateTotalUpgradeJamaah(index) {
            var container = document.getElementById('upgradeJamaahContainer-' + index);
            if (!container) return;
            container.querySelectorAll('.kamar-jumlah-pax').forEach(function(inp) {
                inp.value = 1;
            });
            var total = 0;
            container.querySelectorAll('.hotel-upgrade-item').forEach(function(h) {
                var cb = h.querySelector('.upgrade-hotel-checkbox');
                if (!cb || !cb.checked) return;
                var sub = 0;
                h.querySelectorAll('.kamar-item').forEach(function(item) {
                    sub += hitungSubtotal(item, 1);
                });
                var hid = h.dataset.hotelId;
                var subEl = container.querySelector('.subtotal-hotel-jamaah-' + index + '-' + hid);
                if (subEl) subEl.textContent = rp(sub);
                total += sub;
            });
            var totalEl = document.getElementById('totalUpgradeJamaah-' + index);
            if (totalEl) totalEl.textContent = rp(total);
        }

        function hitungSubtotal(item, defaultPax) {
            var cb = item.querySelector('.kamar-checkbox');
            if (!cb || !cb.checked) return 0;
            var harga = toNum(item.querySelector('.kamar-harga-pax').value);
            var pax = parseInt(item.querySelector('.kamar-jumlah-pax').value) || defaultPax;
            var sub = harga * pax;
            var preview = item.querySelector('.subtotal-value');
            if (preview) preview.textContent = rp(sub);
            return sub;
        }

        function loadKamars(scope, hotelId, container, existingList) {
            container.innerHTML =
                '<div class="text-xs text-gray-400 text-center py-2"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat tipe kamar...</div>';
            fetch(URL_KAMARS + '/' + hotelId)
                .then(function(r) {
                    return r.json();
                })
                .then(function(data) {
                    if (data.count === 0) {
                        container.innerHTML =
                            '<div class="text-xs text-gray-400 text-center py-2">Hotel belum memiliki data kamar.</div>';
                        return;
                    }
                    var jumlah = document.querySelectorAll('.jamaah-row').length;
                    var defaultPax = scope === 'keluarga' ? jumlah : 1;

                    container.innerHTML = '<div class="grid grid-cols-1 gap-2">' + data.html + '</div>' +
                        '<div class="mt-1 flex items-center justify-between bg-orange-50 rounded px-2 py-1">' +
                        '<span class="text-[10px] font-medium text-gray-600">Subtotal hotel ini:</span>' +
                        '<span class="text-xs font-bold text-orange-600 subtotal-hotel-' + scope + '-' + hotelId +
                        '">Rp 0</span></div>';

                    container.querySelectorAll('.kamar-jumlah-pax').forEach(function(inp) {
                        inp.value = defaultPax;
                    });

                    var matches = (existingList || []).filter(function(u) {
                        return parseInt(u.id_hotel) === parseInt(hotelId);
                    });
                    matches.forEach(function(ex) {
                        var cb = container.querySelector('.kamar-checkbox[value="' + ex.id_kamar + '"]');
                        if (!cb) return;
                        cb.checked = true;
                        var parent = cb.closest('.kamar-item');
                        parent.querySelectorAll('input:not(.kamar-checkbox)').forEach(function(inp) {
                            inp.disabled = false;
                            inp.classList.remove('opacity-50', 'bg-gray-50');
                        });
                        var hargaInp = parent.querySelector('.kamar-harga-pax');
                        if (hargaInp) hargaInp.value = rp(ex.harga_per_pax || 0);
                    });

                    container.querySelectorAll('.kamar-checkbox').forEach(function(cb) {
                        cb.addEventListener('change', function() {
                            var p = cb.closest('.kamar-item');
                            p.querySelectorAll('input:not(.kamar-checkbox)').forEach(function(inp) {
                                inp.disabled = !cb.checked;
                                inp.classList.toggle('opacity-50', !cb.checked);
                                inp.classList.toggle('bg-gray-50', !cb.checked);
                            });
                            updateHidden(scope, hotelId, container);
                            recalc(scope);
                        });
                    });
                    container.querySelectorAll('.kamar-harga-pax').forEach(function(inp) {
                        inp.addEventListener('change', function() {
                            updateHidden(scope, hotelId, container);
                            recalc(scope);
                        });
                        inp.addEventListener('keyup', function() {
                            updateHidden(scope, hotelId, container);
                            recalc(scope);
                        });
                    });

                    updateHidden(scope, hotelId, container);
                    recalc(scope);
                })
                .catch(function(err) {
                    console.error(err);
                    container.innerHTML =
                    '<div class="text-xs text-red-500 text-center py-2">Gagal memuat kamar.</div>';
                });
        }

        function recalc(scope) {
            if (scope === 'keluarga') updateTotalUpgradeKeluarga();
            else if (scope.indexOf('jamaah-') === 0) updateTotalUpgradeJamaah(parseInt(scope.replace('jamaah-', '')));
        }

        function updateHidden(scope, hotelId, container) {
            removeUpgradeHidden(scope, hotelId);
            var parentForm = null,
                prefix = '',
                defaultPax = 1;
            if (scope === 'keluarga') {
                parentForm = document.getElementById('keluargaForm');
                prefix = 'upgrade_hotels';
                defaultPax = document.querySelectorAll('.jamaah-row').length;
            } else {
                var idx = parseInt(scope.replace('jamaah-', ''));
                parentForm = document.getElementById('jamaah-row-' + idx);
                prefix = 'jamaahs[' + idx + '][upgrade_hotels]';
                defaultPax = 1;
            }
            if (!parentForm) return;

            var total = 0;
            container.querySelectorAll('.kamar-item').forEach(function(item) {
                var cb = item.querySelector('.kamar-checkbox');
                if (!cb || !cb.checked) return;
                var harga = toNum(item.querySelector('.kamar-harga-pax').value);
                var pax = parseInt(item.querySelector('.kamar-jumlah-pax').value) || defaultPax;
                total += harga * pax;
                var key = prefix + '[' + hotelId + '_' + cb.value + ']';
                var grp = document.createElement('div');
                grp.className = 'upgrade-hidden-group';
                grp.dataset.scope = scope;
                grp.dataset.hotelId = hotelId;
                grp.innerHTML =
                    '<input type="hidden" name="' + key + '[id_hotel]" value="' + hotelId + '">' +
                    '<input type="hidden" name="' + key + '[id_kamar]" value="' + cb.value + '">' +
                    '<input type="hidden" name="' + key + '[tipe_kamar]" value="' + esc(cb.dataset.tipe) + '">' +
                    '<input type="hidden" name="' + key + '[jumlah_pax]" value="' + pax + '">' +
                    '<input type="hidden" name="' + key + '[harga_per_pax]" value="' + harga + '">';
                parentForm.appendChild(grp);
            });
            var subEl = container.querySelector('.subtotal-hotel-' + scope + '-' + hotelId);
            if (subEl) subEl.textContent = rp(total);
        }

        function removeUpgradeHidden(scope, hotelId) {
            var parentForm = scope === 'keluarga' ?
                document.getElementById('keluargaForm') :
                document.getElementById('jamaah-row-' + parseInt(scope.replace('jamaah-', '')));
            if (!parentForm) return;
            parentForm.querySelectorAll('.upgrade-hidden-group[data-scope="' + scope + '"][data-hotel-id="' + hotelId +
                    '"]')
                .forEach(function(el) {
                    el.remove();
                });
        }

        /* ============================================================
         * TEMPLATE BARIS JAMAAH
         * ============================================================ */
        function fileBlock(index, field, label, url) {
            var preview = '';
            if (url) {
                var isPdf = /\.pdf($|\?)/i.test(url);
                preview = '<div class="mb-1">' +
                    (isPdf ?
                        '<a href="' + esc(url) +
                        '" target="_blank"><i class="fas fa-file-pdf text-2xl text-red-500"></i></a>' :
                        '<a href="' + esc(url) + '" target="_blank"><img src="' + esc(url) + '" alt="' + label +
                        '" class="w-16 h-16 object-cover rounded-lg border border-gray-200"></a>') +
                    '<p class="text-xs text-gray-400">File saat ini</p></div>';
            }
            return '<div><label class="block text-xs font-medium text-gray-600 mb-1">' + label + '</label>' + preview +
                '<input type="file" name="jamaahs[' + index + '][' + field + ']" accept=".pdf,.jpg,.jpeg,.png" ' +
                'class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm">' +
                '<p class="text-xs text-gray-400 mt-1">PDF/JPG/PNG Max 2MB' + (url ? ' · kosongkan jika tidak diganti' :
                '') + '</p></div>';
        }

        function inputBlock(index, field, label, value, opts) {
            opts = opts || {};
            return '<div><label class="block text-xs font-medium text-gray-600 mb-1">' + label +
                (opts.required ? ' <span class="text-red-500">*</span>' : '') + '</label>' +
                '<input type="' + (opts.type || 'text') + '" name="jamaahs[' + index + '][' + field + ']" value="' + esc(
                    value) + '" ' +
                'class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm' + (opts.required ? ' wajib-jamaah' :
                '') + '"' +
                (opts.placeholder ? ' placeholder="' + opts.placeholder + '"' : '') + (opts.required ? ' required' : '') +
                '></div>';
        }

        function buildJamaahRow(index, data) {
            data = data || {};
            var upgrades = data.upgrade_hotels || [];

            var hotelOpts = '';
            (SERVER.hotelOptions || []).forEach(function(h) {
                var checked = upgrades.some(function(u) {
                    return parseInt(u.id_hotel) === parseInt(h.id_hotel);
                });
                hotelOpts +=
                    '<div class="hotel-upgrade-item border border-gray-200 rounded-lg" data-hotel-id="' + h
                    .id_hotel + '" data-scope="jamaah-' + index + '">' +
                    '<label class="flex items-center gap-2 p-2 cursor-pointer hover:bg-gray-50 rounded-t-lg">' +
                    '<input type="checkbox" class="upgrade-hotel-checkbox w-4 h-4 text-orange-500 border-gray-300 rounded focus:ring-orange-500" ' +
                    'data-hotel-id="' + h.id_hotel + '" data-scope="jamaah-' + index + '" ' +
                    'onchange="toggleHotelDetailJamaah(' + index + ', ' + h.id_hotel + ')"' + (checked ?
                        ' checked' : '') + '>' +
                    '<div class="flex-1"><p class="text-sm font-medium text-gray-700">' + esc(h.nama_hotel) +
                    '</p>' +
                    '<p class="text-xs text-gray-500"><i class="fas fa-map-marker-alt mr-1"></i> ' + esc(h.kota ||
                        '-') +
                    (h.bintang_text ? ' · ' + esc(h.bintang_text) : '') + '</p></div></label>' +
                    '<div id="hotelDetailContainer-' + index + '-' + h.id_hotel + '" class="' + (checked ? '' :
                        'hidden') + ' border-t border-gray-100 p-2 space-y-2">' +
                    '<div class="text-xs text-gray-400 text-center py-2"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat tipe kamar...</div></div></div>';
            });

            var hubunganOpts = '';
            (SERVER.hubunganOptions || []).forEach(function(o) {
                hubunganOpts += '<option value="' + esc(o) + '"' + (data.hubungan_keluarga === o ? ' selected' :
                    '') + '>' + esc(o) + '</option>';
            });

            var isPassport = (data.is_pembuatan_passport === true || String(data.is_pembuatan_passport) === '1') ? 1 : 0;
            var feeVal = toNum(data.pendampingan_fee);
            var petugasVal = toNum(data.pendampingan_fee_petugas);
            var kepala = (data.is_kepala_keluarga === true || String(data.is_kepala_keluarga) === '1');
            var cls = 'w-full px-3 py-2 border border-gray-200 rounded-lg text-sm';

            return '' +
                '<div class="jamaah-row bg-gray-50 rounded-xl p-4 mb-3 border border-gray-200" id="jamaah-row-' + index +
                '" data-full="0">' +
                '<div class="flex items-center justify-between mb-3">' +
                '<span class="jamaah-label text-sm font-medium text-gray-700">Jamaah #' + (index + 1) + '</span>' +
                '<button type="button" onclick="removeJamaah(this)" class="text-red-500 hover:text-red-700 text-sm"><i class="fas fa-times"></i> Hapus</button></div>' +
                '<input type="hidden" name="jamaahs[' + index + '][id_jamaah]" value="' + esc(data.id_jamaah || '') + '">' +

                '<div class="grid grid-cols-1 md:grid-cols-3 gap-3">' +
                inputBlock(index, 'nama_lengkap', 'Nama Lengkap', data.nama_lengkap, {
                    required: true
                }) +
                inputBlock(index, 'nik', 'NIK', data.nik, {
                    required: true,
                    placeholder: '16 digit NIK'
                }) +
                inputBlock(index, 'nama_ayah', 'Nama Ayah', data.nama_ayah, {
                    required: true
                }) +
                '</div>' +

                '<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">' +
                inputBlock(index, 'pekerjaan', 'Pekerjaan', data.pekerjaan, {
                    required: true
                }) +
                '<div><label class="block text-xs font-medium text-gray-600 mb-1">Jenis Kelamin <span class="text-red-500">*</span></label>' +
                '<select name="jamaahs[' + index + '][jenis_kelamin]" class="' + cls + ' wajib-jamaah" required>' +
                '<option value="">-- Pilih --</option>' +
                '<option value="L"' + (data.jenis_kelamin === 'L' ? ' selected' : '') + '>Laki-laki</option>' +
                '<option value="P"' + (data.jenis_kelamin === 'P' ? ' selected' : '') +
                '>Perempuan</option></select></div>' +
                '<div><label class="block text-xs font-medium text-gray-600 mb-1">Status Kawin <span class="text-red-500">*</span></label>' +
                '<select name="jamaahs[' + index + '][status_kawin]" class="' + cls + ' wajib-jamaah" required>' +
                '<option value="">-- Pilih --</option>' + ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'].map(
                    function(s) {
                        return '<option value="' + s + '"' + (data.status_kawin === s ? ' selected' : '') + '>' + s +
                            '</option>';
                    }).join('') + '</select></div>' +
                '</div>' +

                '<div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">' +
                inputBlock(index, 'wa', 'WhatsApp', data.wa, {
                    required: true,
                    placeholder: '08xxxxxxxxxx'
                }) +
                inputBlock(index, 'tempat_lahir', 'Tempat Lahir', data.tempat_lahir, {
                    required: true
                }) +
                '</div>' +

                '<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">' +
                inputBlock(index, 'tanggal_lahir', 'Tanggal Lahir', data.tanggal_lahir, {
                    type: 'date'
                }) +
                '</div>' +

                '<div class="mt-3 pt-3 border-t border-gray-200">' +
                '<h6 class="text-xs font-semibold text-gray-700 mb-2 flex items-center"><i class="fas fa-map-marker-alt text-yellow-500 mr-1.5"></i> Alamat Domisili</h6>' +
                '<div class="grid grid-cols-1 md:grid-cols-2 gap-3">' +
                '<div><label class="block text-xs font-medium text-gray-600 mb-1">Hubungan Keluarga</label>' +
                '<select name="jamaahs[' + index + '][hubungan_keluarga]" class="' + cls +
                '"><option value="">-- Pilih Hubungan --</option>' + hubunganOpts + '</select></div>' +
                inputBlock(index, 'alamat', 'Alamat', data.alamat, {
                    placeholder: 'Jl. / RT / RW / No.'
                }) +
                '</div>' +
                '<div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">' +
                inputBlock(index, 'provinsi', 'Provinsi', data.provinsi, {
                    placeholder: 'Contoh: Jawa Barat'
                }) +
                inputBlock(index, 'kota_kabupaten', 'Kota / Kabupaten', data.kota_kabupaten, {
                    placeholder: 'Kota/Kabupaten'
                }) +
                '</div>' +
                '<div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">' +
                inputBlock(index, 'kecamatan', 'Kecamatan', data.kecamatan, {
                    placeholder: 'Kecamatan'
                }) +
                inputBlock(index, 'kelurahan', 'Kelurahan / Desa', data.kelurahan, {
                    placeholder: 'Kelurahan/Desa'
                }) +
                '</div></div>' +

                '<div class="mt-3 pt-3 border-t border-gray-200"><div class="bg-blue-50 rounded-lg p-3 border border-blue-100">' +
                '<h6 class="text-xs font-semibold text-blue-700 mb-2 flex items-center"><i class="fas fa-plane text-blue-500 mr-1.5"></i> Keberangkatan & Harga (Kota Asal Jamaah)</h6>' +
                '<div class="grid grid-cols-1 md:grid-cols-3 gap-3">' +
                '<div><label class="block text-xs font-medium text-gray-600 mb-1">Kota Asal <span class="text-red-500">*</span></label>' +
                '<select name="jamaahs[' + index + '][kota_asal]" data-jamaah-index="' + index + '" data-pending="' + esc(
                    data.kota_asal || '') + '" ' +
                'class="kota-asal-select ' + cls + ' bg-white wajib-jamaah" onchange="onJamaahKotaChange(' + index +
                ')" required>' +
                '<option value="">-- Pilih Produk, Bulan & Periode Harga di atas dulu --</option></select></div>' +
                '<div><label class="block text-xs font-medium text-gray-600 mb-1">Pulau</label>' +
                '<input type="text" name="jamaahs[' + index + '][pulau]" value="' + esc(data.pulau) + '" class="' + cls +
                ' bg-white cursor-not-allowed" readonly placeholder="Otomatis"></div>' +
                '<div><label class="block text-xs font-medium text-gray-600 mb-1">Bandara Keberangkatan</label>' +
                '<input type="text" name="jamaahs[' + index + '][bandara_keberangkatan]" value="' + esc(data
                    .bandara_keberangkatan) + '" class="' + cls +
                ' bg-white cursor-not-allowed" readonly placeholder="Otomatis"></div>' +
                '</div>' +
                '<div id="harga-jamaah-' + index +
                '" class="mt-2"><p class="text-xs text-gray-400 italic">Pilih kota asal untuk melihat harga</p></div>' +
                '<input type="hidden" name="jamaahs[' + index + '][id_keberangkatan]" value="">' +
                '</div></div>' +

                '<div class="mt-3 pt-3 border-t border-gray-200">' +
                '<h6 class="text-xs font-semibold text-gray-700 mb-2 flex items-center"><i class="fas fa-passport text-yellow-500 mr-1.5"></i> Passport & Dokumen</h6>' +
                '<div class="grid grid-cols-1 md:grid-cols-2 gap-3">' +
                inputBlock(index, 'nomor_paspor', 'Nomor Paspor', data.nomor_paspor) +
                '<div><label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer mt-6">' +
                '<input type="checkbox" name="jamaahs[' + index +
                '][is_kepala_keluarga]" value="1" class="w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500"' +
                (kepala ? ' checked' : '') + '>' +
                '<span>Kepala Keluarga / Kelompok</span></label></div></div>' +
                '<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">' +
                inputBlock(index, 'paspor_terbit', 'Tanggal Terbit Paspor', data.paspor_terbit, {
                    type: 'date'
                }) +
                inputBlock(index, 'paspor_expired', 'Tanggal Berakhir Paspor', data.paspor_expired, {
                    type: 'date'
                }) +
                inputBlock(index, 'paspor_diterbitkan_di', 'Diterbitkan Di', data.paspor_diterbitkan_di, {
                    placeholder: 'Kota/Negara'
                }) +
                '</div>' +

                '<div class="mt-3 pt-3 border-t border-gray-200"><div class="mb-3">' +
                '<label class="block text-xs font-medium text-gray-600 mb-1.5">Apakah ada Pembuatan Passport? <span class="text-red-500">*</span></label>' +
                '<div class="inline-flex rounded-lg overflow-hidden border border-gray-300">' +
                '<button type="button" onclick="setPembuatanPassport(' + index + ', 1)" id="btnYa-' + index +
                '" class="px-6 py-2 text-sm font-medium transition-colors ' +
                (isPassport ? 'bg-green-500 text-white' : 'bg-white text-gray-600 hover:bg-gray-50') +
                '"><i class="fas fa-check mr-1"></i> YA</button>' +
                '<button type="button" onclick="setPembuatanPassport(' + index + ', 0)" id="btnTidak-' + index +
                '" class="px-6 py-2 text-sm font-medium transition-colors border-l border-gray-300 ' +
                (isPassport ? 'bg-white text-gray-600 hover:bg-gray-50' : 'bg-red-500 text-white') +
                '"><i class="fas fa-times mr-1"></i> TIDAK</button></div>' +
                '<input type="hidden" name="jamaahs[' + index + '][is_pembuatan_passport]" id="is_pembuatan_passport-' +
                index + '" value="' + isPassport + '"></div>' +

                '<div class="grid grid-cols-1 md:grid-cols-2 gap-3">' +
                '<div><label class="block text-xs font-medium text-gray-600 mb-1">Pembayaran Passport</label><div class="relative">' +
                '<span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rp</span>' +
                '<input type="text" name="jamaahs[' + index + '][pendampingan_fee]" value="' + feeVal.toLocaleString(
                    'id-ID') + '" ' +
                'oninput="formatRupiah(this); updateTotalPendampingan(' + index +
                ')" onfocus="handleZeroFocus(this)" onblur="handleZeroBlur(this)" ' +
                'class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="0"></div></div>' +
                '<div id="feePetugasContainer-' + index + '" class="' + (isPassport ? '' : 'hidden') + '">' +
                '<label class="block text-xs font-medium text-gray-600 mb-1">Pendapatan Perusahaan</label><div class="relative">' +
                '<span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rp</span>' +
                '<input type="text" name="jamaahs[' + index + '][pendampingan_fee_petugas]" id="pendampingan_fee_petugas-' +
                index + '" value="' + petugasVal.toLocaleString('id-ID') + '" ' +
                'oninput="formatRupiah(this); updateTotalPendampingan(' + index +
                ')" onfocus="handleZeroFocus(this)" onblur="handleZeroBlur(this)" ' +
                'class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="0"></div></div></div>' +
                '<div class="mt-2 text-xs text-gray-500">Total Pembuatan Passport: <span class="font-bold text-blue-600" id="total-pendampingan-' +
                index + '">' +
                rp(feeVal + (isPassport ? petugasVal : 0)) + '</span></div></div></div>' +

                '<div class="mt-3 pt-3 border-t border-gray-200">' +
                '<div class="flex items-center justify-between mb-2">' +
                '<h6 class="text-xs font-semibold text-gray-700 flex items-center"><i class="fas fa-hotel text-orange-500 mr-1.5"></i> Upgrade Hotel & Kamar Jamaah ' +
                '<span class="ml-2 text-[10px] text-gray-400 font-normal">(opsional · khusus jamaah ini)</span></h6>' +
                '<button type="button" onclick="toggleUpgradeJamaah(' + index +
                ')" class="text-xs text-blue-500 hover:text-blue-700 font-medium"><i class="fas fa-plus mr-1"></i> Atur Hotel</button></div>' +
                '<div id="upgradeJamaahContainer-' + index + '" class="' + (upgrades.length ? '' : 'hidden') +
                ' bg-orange-50 rounded-lg p-3 border border-orange-200">' +
                '<p class="text-xs text-orange-700 mb-2"><i class="fas fa-info-circle mr-1"></i> Biaya upgrade ini hanya dibebankan ke jamaah ini.</p>' +
                '<div class="max-h-64 overflow-y-auto border border-gray-200 rounded-lg bg-white p-2 space-y-2">' +
                hotelOpts + '</div>' +
                '<div class="mt-2 flex items-center justify-between bg-white rounded-lg border border-orange-200 px-3 py-2">' +
                '<span class="text-xs font-medium text-gray-700"><i class="fas fa-calculator mr-1 text-orange-500"></i> Total Upgrade Jamaah:</span>' +
                '<span id="totalUpgradeJamaah-' + index +
                '" class="text-sm font-bold text-orange-600">Rp 0</span></div></div></div>' +

                '<div class="grid grid-cols-1 md:grid-cols-4 gap-3 mt-3 pt-3 border-t border-gray-200">' +
                fileBlock(index, 'file_ktp_kk', 'File KTP/KK', data.file_ktp_kk_url) +
                fileBlock(index, 'file_vaksin', 'File Vaksin', data.file_vaksin_url) +
                fileBlock(index, 'file_visa', 'File Visa', data.file_visa_url) +
                fileBlock(index, 'file_paspor', 'File Paspor', data.file_paspor_url) +
                '</div></div>';
        }

        function appendJamaah(data) {
            var container = document.getElementById('jamaahContainer');
            var wrapper = document.createElement('div');
            var idx = JAMAAH_INDEX++;
            wrapper.innerHTML = buildJamaahRow(idx, data || {});
            container.appendChild(wrapper.firstElementChild);

            var sel = document.querySelector('select[name="jamaahs[' + idx + '][kota_asal]"]');
            if (sel) fillKotaSelect(sel);
            if (sel && sel.value) onJamaahKotaChange(idx);

            // restore upgrade hotel jamaah yang sudah ada
            ((data && data.upgrade_hotels) || []).forEach(function(u) {
                var c = document.getElementById('hotelDetailContainer-' + idx + '-' + u.id_hotel);
                var cb = document.querySelector('.upgrade-hotel-checkbox[data-scope="jamaah-' + idx +
                    '"][data-hotel-id="' + u.id_hotel + '"]');
                if (c && cb && cb.checked && !c.dataset.loaded) {
                    c.dataset.loaded = '1';
                    loadKamars('jamaah-' + idx, u.id_hotel, c, data.upgrade_hotels);
                }
            });
        }

        function addJamaah() {
            appendJamaah({});
            afterJamaahCountChange();
        }

        function removeJamaah(btn) {
            var rows = document.querySelectorAll('.jamaah-row');
            if (rows.length <= 1) {
                alert('Minimal harus ada 1 jamaah.');
                return;
            }
            if (!confirm('Yakin ingin menghapus jamaah ini?')) return;
            btn.closest('.jamaah-row').remove();
            document.querySelectorAll('.jamaah-row .jamaah-label').forEach(function(l, i) {
                l.textContent = 'Jamaah #' + (i + 1);
            });
            afterJamaahCountChange();
        }

        function afterJamaahCountChange() {
            updateFeeAgentPerJamaah();
            hitungDiskonKelompok();
            updateTotalUpgradeKeluarga();
        }

        /* ============================================================
         * INIT (PREFILL DARI DATABASE)
         * ============================================================ */
        document.addEventListener('DOMContentLoaded', function() {
            // 1) render semua jamaah yang sudah ada
            if (INIT_JAMAAHS.length) {
                INIT_JAMAAHS.forEach(function(j) {
                    appendJamaah(j);
                });
            } else {
                appendJamaah({});
            }

            // 2) restore upgrade hotel keluarga yang sudah ada
            INIT_UP_KLG.forEach(function(u) {
                var c = document.getElementById('hotelDetailContainer-keluarga-' + u.id_hotel);
                var cb = document.querySelector(
                    '.upgrade-hotel-checkbox[data-scope="keluarga"][data-hotel-id="' + u.id_hotel + '"]'
                    );
                if (c && cb && cb.checked && !c.dataset.loaded) {
                    c.dataset.loaded = '1';
                    loadKamars('keluarga', u.id_hotel, c, INIT_UP_KLG);
                }
            });

            afterJamaahCountChange();

            // 3) event
            document.getElementById('produk_paket').addEventListener('change', function() {
                onFlowProdukChange(false);
            });
            document.getElementById('bulan_keberangkatan_key').addEventListener('change', function() {
                onFlowBulanChange(false);
            });
            document.getElementById('periode_harga_key').addEventListener('change', onFlowPeriodeChange);
            document.getElementById('id_diskon').addEventListener('change', hitungDiskonKelompok);

            // 4) prefill alur Produk -> Bulan -> Periode -> Kota -> Harga
            if (document.getElementById('produk_paket').value) onFlowProdukChange(true);

            document.addEventListener('input', function(e) {
                if (e.target.classList && e.target.classList.contains('wajib-jamaah') && e.target.value
                    .trim() !== '') {
                    e.target.classList.remove('border-red-500', 'ring-2', 'ring-red-300');
                    e.target.classList.add('border-gray-200');
                }
            });

            document.getElementById('keluargaForm').addEventListener('submit', function(e) {
                if (!validateFlowKeluarga() || !validateJamaah()) {
                    e.preventDefault();
                    return false;
                }
                var fee = document.getElementById('fee_agent');
                if (fee) fee.value = String(toNum(fee.value));
                document.querySelectorAll(
                        'input[name$="[pendampingan_fee]"], input[name$="[pendampingan_fee_petugas]"]')
                    .forEach(function(inp) {
                        inp.value = String(toNum(inp.value));
                    });
            });
        });
    </script>
@endpush
