@extends('layouts.app')

@section('title', 'Tambah Keluarga / Kelompok - Arrum Tour')
@section('page-title', 'Tambah Keluarga / Kelompok')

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
        <span class="text-gray-500 font-medium">Tambah</span>
    </li>
@endsection

@section('content')
    <div class="mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h5 class="text-sm font-semibold text-gray-700">Form Tambah Keluarga / Kelompok</h5>
                <p class="text-xs text-gray-400 mt-0.5">Lengkapi data keluarga / kelompok dan jamaah</p>
            </div>

            <form action="{{ route('transaksional.keluarga.store') }}" method="POST" id="keluargaForm"
                enctype="multipart/form-data">
                @csrf

                <div class="p-6 space-y-6">
                    {{-- ============================================================ --}}
                    {{-- INFORMASI KELUARGA + FLOW PRODUK                          --}}
                    {{-- ============================================================ --}}
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-users text-yellow-500 mr-2"></i> Informasi Keluarga / Kelompok
                        </h6>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                    Nama Keluarga / Kelompok <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="nama_keluarga" value="{{ old('nama_keluarga') }}"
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
                                            {{ old('produk_paket') == $produk->nama_produk ? 'selected' : '' }}>
                                            {{ $produk->nama_produk }}{{ $produk->durasi_hari ? ' (' . $produk->durasi_hari . ' Hari)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('produk_paket')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Flow 4 langkah --}}
                        <div id="flowKeluargaError" class="hidden mt-3 bg-red-50 border border-red-200 rounded-xl p-3">
                            <p class="text-sm text-red-600 flex items-start">
                                <i class="fas fa-exclamation-triangle mt-0.5 mr-2"></i>
                                <span id="flowKeluargaErrorText">Lengkapi langkah produk & keberangkatan.</span>
                            </p>
                        </div>

                        <div class="mt-4 space-y-4">

                            {{-- STEP 2: BULAN KEBERANGKATAN --}}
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

                            {{-- STEP 3: PERIODE HARGA --}}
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

                            {{-- STEP 4: KOTA ASAL --}}
                            <div id="stepKota" class="border rounded-xl p-4 bg-white hidden">
                                <div class="flex items-center gap-2 mb-2">
                                    <span
                                        class="w-6 h-6 rounded-full bg-yellow-500 text-white text-xs flex items-center justify-center font-bold">4</span>
                                    <label class="font-semibold text-sm text-gray-700">Pilih Kota Asal <span
                                            class="text-red-500">*</span></label>
                                </div>
                                <select id="kota_asal_default" name="kota_asal_default"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm">
                                    <option value="">-- Pilih Kota Asal --</option>
                                </select>
                                <p id="loadingKota" class="text-xs text-gray-500 mt-1 hidden"><i
                                        class="fas fa-spinner fa-spin mr-1"></i> Memuat kota...</p>
                            </div>

                            {{-- STEP 5: HARGA --}}
                            <div id="stepHarga" class="border-2 border-yellow-400 rounded-xl p-4 bg-yellow-50 hidden">
                                <div class="flex items-center gap-2 mb-3">
                                    <span
                                        class="w-6 h-6 rounded-full bg-green-500 text-white text-xs flex items-center justify-center font-bold">5</span>
                                    <label class="font-semibold text-sm text-gray-700">Harga Default Keluarga</label>
                                </div>
                                <div id="hargaContent" class="space-y-2 text-sm"></div>
                            </div>

                            <div id="placeholder-belum-pilih"
                                class="bg-gray-50 rounded-xl p-4 border border-gray-200 text-center">
                                <p class="text-sm text-gray-400"><i class="fas fa-info-circle mr-1"></i> Pilih produk paket
                                    terlebih dahulu</p>
                            </div>
                        </div>

                        {{-- Hidden input flow --}}
                        <input type="hidden" name="bulan_keberangkatan" id="bulan_keberangkatan_hidden"
                            value="{{ old('bulan_keberangkatan') }}">
                        <input type="hidden" name="tahun_keberangkatan" id="tahun_keberangkatan_hidden"
                            value="{{ old('tahun_keberangkatan') }}">
                        <input type="hidden" name="bulan_harga" id="bulan_harga_hidden"
                            value="{{ old('bulan_harga') }}">
                        <input type="hidden" name="tahun_harga" id="tahun_harga_hidden"
                            value="{{ old('tahun_harga') }}">
                        <input type="hidden" name="id_produk_keberangkatan" id="id_produk_keberangkatan_hidden"
                            value="{{ old('id_produk_keberangkatan') }}">
                        <input type="hidden" name="id_produk_harga_bulanan" id="id_produk_harga_bulanan_hidden"
                            value="{{ old('id_produk_harga_bulanan') }}">
                        <input type="hidden" name="harga_default" id="harga_default_hidden"
                            value="{{ old('harga_default') }}">
                    </div>

                    {{-- ============================================================ --}}
                    {{-- AGENT                                                       --}}
                    {{-- ============================================================ --}}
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
                                        @foreach ($agents as $agent)
                                            <option value="{{ $agent->name }}"
                                                {{ old('agent') == $agent->name ? 'selected' : '' }}>
                                                {{ $agent->name }}{{ $agent->phone ? ' - ' . $agent->phone : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('agent')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Fee Agent Total
                                        Keluarga</label>
                                    <div class="relative">
                                        <span
                                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Rp</span>
                                        <input type="text" name="fee_agent" id="fee_agent"
                                            value="{{ old('fee_agent', 0) }}"
                                            class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl text-sm"
                                            placeholder="0" oninput="formatRupiah(this); updateFeeAgentPerJamaah();"
                                            onfocus="handleZeroFocus(this)" onblur="handleZeroBlur(this)">
                                    </div>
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

                    {{-- ============================================================ --}}
                    {{-- DISKON                                                      --}}
                    {{-- ============================================================ --}}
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
                                            {{ old('id_diskon') == $diskon->id_diskon ? 'selected' : '' }}>
                                            {{ $diskon->nama_diskon }} (-{{ $diskon->nilai_diskon_formatted }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Keterangan Diskon</label>
                                <input type="text" name="keterangan_diskon" value="{{ old('keterangan_diskon') }}"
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

                    {{-- ============================================================ --}}
                    {{-- UPGRADE HOTEL KELUARGA                                     --}}
                    {{-- ============================================================ --}}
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
                            class="hidden bg-orange-50 rounded-lg p-3 border border-orange-200">
                            <p class="text-xs text-orange-700 mb-2">
                                <i class="fas fa-info-circle mr-1"></i>
                                Biaya upgrade ini akan <strong>dibagi rata</strong> ke seluruh jamaah dalam keluarga.
                            </p>

                            <div class="max-h-64 overflow-y-auto border border-gray-200 rounded-lg bg-white p-2 space-y-2">
                                @foreach ($hotelOptions as $hotel)
                                    <div class="hotel-upgrade-item border border-gray-200 rounded-lg"
                                        data-hotel-id="{{ $hotel->id_hotel }}" data-scope="keluarga">
                                        <label
                                            class="flex items-center gap-2 p-2 cursor-pointer hover:bg-gray-50 rounded-t-lg">
                                            <input type="checkbox"
                                                class="upgrade-hotel-checkbox w-4 h-4 text-orange-500 border-gray-300 rounded focus:ring-orange-500"
                                                data-hotel-id="{{ $hotel->id_hotel }}" data-scope="keluarga"
                                                onchange="toggleHotelDetailKeluarga({{ $hotel->id_hotel }})">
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
                                            class="hidden border-t border-gray-100 p-2 space-y-2">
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

                    {{-- ============================================================ --}}
                    {{-- DAFTAR JAMAAH                                               --}}
                    {{-- ============================================================ --}}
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

                    {{-- ============================================================ --}}
                    {{-- CATATAN                                                     --}}
                    {{-- ============================================================ --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Catatan Tambahan</label>
                        <textarea name="catatan_tambahan" rows="2" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm">{{ old('catatan_tambahan') }}</textarea>
                    </div>

                    {{-- ACTIONS --}}
                    <div class="flex items-center justify-end gap-3 pt-4">
                        <a href="{{ route('transaksional.keluarga.index') }}"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 text-sm font-medium">
                            Batal
                        </a>
                        <button type="submit" id="btnSubmit"
                            class="px-4 py-2 bg-yellow-500 text-white rounded-xl hover:bg-yellow-600 text-sm font-medium">
                            <i class="fas fa-save mr-2"></i> Simpan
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
        window.__KELUARGA_DATA__ = {
            hotelOptions: @json($hotelOptions),
            hubunganOptions: @json($hubunganOptions),
            kotaAsals: @json($kotaAsals),
        };

        var JAMAHA_INDEX = 0;

        /* ============================================================
         * STATE FLOW
         * ============================================================ */
        var flowSelectedProduk = '';
        var flowSelectedKeberangkatanId = '';
        var flowSelectedBulanLabel = '';
        var flowSelectedPeriodeKey = '';
        var flowSelectedPeriodeLabel = '';
        var flowSelectedKotaId = '';
        var flowSelectedKotaNama = '';
        var flowSelectedPulau = '';
        var flowSelectedBandara = '';
        var flowHargaData = null;

        /* ============================================================
         * HELPER FORMAT
         * ============================================================ */
        function formatRupiah(element) {
            let raw = element.value.replace(/[^,\d]/g, '');
            if (raw === '') {
                element.value = '';
                return;
            }
            raw = raw.replace(/^0+(?=\d)/, '');
            element.value = raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function handleZeroFocus(element) {
            if (element.value === '0' || element.value === '0.000' || element.value === '') element.value = '';
        }

        function handleZeroBlur(element) {
            if (element.value === '' || element.value === '0') element.value = '0';
            formatRupiah(element);
        }

        function formatRupiahKamar(input) {
            let v = input.value.replace(/[^,\d]/g, '').replace(/^Rp\s*/, '').replace(/\./g, '');
            if (v === '' || isNaN(v)) v = '0';
            input.value = 'Rp ' + parseInt(v).toLocaleString('id-ID');
        }

        function getBulanName(bulan) {
            const n = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober',
                'November', 'Desember'
            ];
            return n[parseInt(bulan) - 1] || bulan;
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
            if (!flowSelectedKotaId) missing.push('Kota Asal');
            if (!flowHargaData || !flowHargaData.success) missing.push('Harga');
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
                tempat_lahir: 'Tempat Lahir'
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
         * FEE AGENT
         * ============================================================ */
        function updateFeeAgentPerJamaah() {
            var input = document.getElementById('fee_agent');
            var container = document.getElementById('feeAgentPerJamaahInfo');
            if (!input) return;
            var totalFee = parseInt(input.value.replace(/\./g, '')) || 0;
            var jumlah = document.querySelectorAll('.jamaah-row').length;
            var per = jumlah > 0 ? Math.round(totalFee / jumlah) : 0;
            if (totalFee > 0 && jumlah > 0) {
                container.classList.remove('hidden');
                document.getElementById('infoTotalFeeAgent').textContent = 'Rp ' + totalFee.toLocaleString('id-ID');
                document.getElementById('infoJumlahJamaahFee').textContent = jumlah + ' orang';
                document.getElementById('infoFeeAgentPerOrang').textContent = 'Rp ' + per.toLocaleString('id-ID');
            } else {
                container.classList.add('hidden');
            }
        }

        /* ============================================================
         * DISKON
         * ============================================================ */
        function hitungDiskonKelompok() {
            var sel = document.getElementById('id_diskon');
            if (!sel) return;
            var container = document.getElementById('infoDiskonContainer');
            var totalDiskon = parseInt(sel.options[sel.selectedIndex]?.dataset?.nilai || 0);
            var jumlah = document.querySelectorAll('.jamaah-row').length;
            var per = jumlah > 0 ? Math.round(totalDiskon / jumlah) : 0;
            if (totalDiskon > 0 && jumlah > 0) {
                container.classList.remove('hidden');
                document.getElementById('infoTotalDiskon').textContent = 'Rp ' + totalDiskon.toLocaleString('id-ID');
                document.getElementById('infoJumlahJamaah').textContent = jumlah + ' orang';
                document.getElementById('infoDiskonPerOrang').textContent = 'Rp ' + per.toLocaleString('id-ID');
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
                var fee = parseInt(feeInput.value.replace(/\./g, '')) || 0;
                var petugas = (hidden && hidden.value === '1' && petugasInput) ?
                    (parseInt(petugasInput.value.replace(/\./g, '')) || 0) : 0;
                totalSpan.textContent = 'Rp ' + (fee + petugas).toLocaleString('id-ID');
            }
        }

        /* ============================================================
         * FLOW: Produk -> Bulan -> Periode Harga -> Kota -> Harga
         * ============================================================ */
        function loadFlowProduk() {
            var produk = document.getElementById('produk_paket');
            if (produk && produk.value) onFlowProdukChange();
        }

        function onFlowProdukChange() {
            var produk = document.getElementById('produk_paket');
            flowSelectedProduk = produk ? produk.value : '';
            flowSelectedKeberangkatanId = '';
            flowSelectedBulanLabel = '';
            flowSelectedPeriodeKey = '';
            flowSelectedPeriodeLabel = '';
            flowSelectedKotaId = '';
            flowSelectedKotaNama = '';
            flowSelectedPulau = '';
            flowSelectedBandara = '';
            flowHargaData = null;

            var stepBulan = document.getElementById('stepBulan');
            var stepPeriode = document.getElementById('stepPeriodeHarga');
            var stepKota = document.getElementById('stepKota');
            var stepHarga = document.getElementById('stepHarga');
            var placeholder = document.getElementById('placeholder-belum-pilih');
            var bulanSelect = document.getElementById('bulan_keberangkatan_key');
            var periodeSelect = document.getElementById('periode_harga_key');
            var kotaSelect = document.getElementById('kota_asal_default');
            var emptyBulan = document.getElementById('emptyBulan');
            var loadingBulan = document.getElementById('loadingBulan');

            if (stepPeriode) stepPeriode.classList.add('hidden');
            if (stepKota) stepKota.classList.add('hidden');
            if (stepHarga) stepHarga.classList.add('hidden');
            if (kotaSelect) kotaSelect.innerHTML = '<option value="">-- Pilih Kota Asal --</option>';
            if (periodeSelect) periodeSelect.innerHTML = '<option value="">-- Pilih Periode Harga --</option>';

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

            fetch("{{ route('transaksional.keluarga.flow.bulan') }}?produk_paket=" + encodeURIComponent(
                    flowSelectedProduk))
                .then(r => r.json())
                .then(json => {
                    if (loadingBulan) loadingBulan.classList.add('hidden');
                    var list = json.data || [];
                    if (bulanSelect) {
                        bulanSelect.innerHTML = '<option value="">-- Pilih Bulan --</option>';
                        list.forEach(b => {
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
                })
                .catch(err => {
                    console.error(err);
                    if (loadingBulan) loadingBulan.classList.add('hidden');
                });
        }

        function onFlowBulanChange() {
            var sel = document.getElementById('bulan_keberangkatan_key');
            var opt = sel ? sel.options[sel.selectedIndex] : null;
            flowSelectedKeberangkatanId = sel ? sel.value : '';
            flowSelectedBulanLabel = opt ? (opt.dataset.label || opt.textContent) : '';
            flowSelectedPeriodeKey = '';
            flowSelectedPeriodeLabel = '';
            flowSelectedKotaId = '';
            flowSelectedKotaNama = '';
            flowSelectedPulau = '';
            flowSelectedBandara = '';
            flowHargaData = null;

            var stepPeriode = document.getElementById('stepPeriodeHarga');
            var stepKota = document.getElementById('stepKota');
            var stepHarga = document.getElementById('stepHarga');
            var periodeSelect = document.getElementById('periode_harga_key');
            var kotaSelect = document.getElementById('kota_asal_default');
            var loadingPeriode = document.getElementById('loadingPeriode');
            var emptyPeriode = document.getElementById('emptyPeriode');

            if (stepKota) stepKota.classList.add('hidden');
            if (stepHarga) stepHarga.classList.add('hidden');
            if (kotaSelect) kotaSelect.innerHTML = '<option value="">-- Pilih Kota Asal --</option>';

            if (!flowSelectedKeberangkatanId) {
                if (stepPeriode) stepPeriode.classList.add('hidden');
                return;
            }

            if (stepPeriode) stepPeriode.classList.remove('hidden');
            if (periodeSelect) periodeSelect.innerHTML = '<option value="">-- Pilih Periode Harga --</option>';
            if (emptyPeriode) emptyPeriode.classList.add('hidden');
            if (loadingPeriode) loadingPeriode.classList.remove('hidden');

            fetch("{{ route('transaksional.keluarga.flow.periode-harga') }}?keberangkatan_id=" + encodeURIComponent(
                    flowSelectedKeberangkatanId))
                .then(r => r.json())
                .then(json => {
                    if (loadingPeriode) loadingPeriode.classList.add('hidden');
                    var list = json.data || [];
                    if (periodeSelect) {
                        periodeSelect.innerHTML = '<option value="">-- Pilih Periode Harga --</option>';
                        list.forEach(p => {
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
                })
                .catch(err => {
                    console.error(err);
                    if (loadingPeriode) loadingPeriode.classList.add('hidden');
                });
        }

        function onFlowPeriodeChange() {
            var sel = document.getElementById('periode_harga_key');
            var opt = sel ? sel.options[sel.selectedIndex] : null;
            flowSelectedPeriodeKey = sel ? sel.value : '';
            flowSelectedPeriodeLabel = opt ? (opt.dataset.label || opt.textContent) : '';
            flowSelectedKotaId = '';
            flowSelectedKotaNama = '';
            flowSelectedPulau = '';
            flowSelectedBandara = '';
            flowHargaData = null;

            var stepKota = document.getElementById('stepKota');
            var stepHarga = document.getElementById('stepHarga');
            var kotaSelect = document.getElementById('kota_asal_default');
            var loadingKota = document.getElementById('loadingKota');

            if (stepHarga) stepHarga.classList.add('hidden');
            if (kotaSelect) kotaSelect.innerHTML = '<option value="">-- Pilih Kota Asal --</option>';

            if (!flowSelectedPeriodeKey) {
                if (stepKota) stepKota.classList.add('hidden');
                return;
            }

            if (stepKota) stepKota.classList.remove('hidden');
            if (loadingKota) loadingKota.classList.remove('hidden');

            var params = new URLSearchParams({
                keberangkatan_id: flowSelectedKeberangkatanId,
                bulan_harga: opt ? opt.dataset.bulan : '',
                tahun_harga: opt ? opt.dataset.tahun : ''
            });
            fetch("{{ route('transaksional.keluarga.flow.kota') }}?" + params.toString())
                .then(r => r.json())
                .then(json => {
                    if (loadingKota) loadingKota.classList.add('hidden');
                    var list = json.data || [];
                    if (kotaSelect) {
                        kotaSelect.innerHTML = '<option value="">-- Pilih Kota Asal --</option>';
                        list.forEach(k => {
                            var o = document.createElement('option');
                            o.value = k.id_kota;
                            o.textContent = k.nama_kota + (k.bandara ? ' (' + k.bandara + ')' : '');
                            o.dataset.nama = k.nama_kota;
                            o.dataset.pulau = k.pulau || '';
                            o.dataset.bandara = k.bandara || '';
                            kotaSelect.appendChild(o);
                        });
                        if (list.length === 0) kotaSelect.innerHTML = '<option value="">-- Tidak ada kota --</option>';
                    }
                })
                .catch(err => {
                    console.error(err);
                    if (loadingKota) loadingKota.classList.add('hidden');
                });
        }

        function onFlowKotaChange() {
            var sel = document.getElementById('kota_asal_default');
            var opt = sel ? sel.options[sel.selectedIndex] : null;
            flowSelectedKotaId = sel ? sel.value : '';
            flowSelectedKotaNama = opt ? (opt.dataset.nama || opt.textContent) : '';
            flowSelectedPulau = opt ? (opt.dataset.pulau || '') : '';
            flowSelectedBandara = opt ? (opt.dataset.bandara || '') : '';
            flowHargaData = null;

            var stepHarga = document.getElementById('stepHarga');
            var hargaContent = document.getElementById('hargaContent');

            if (!flowSelectedKotaId) {
                if (stepHarga) stepHarga.classList.add('hidden');
                if (hargaContent) hargaContent.innerHTML = '';
                return;
            }

            if (hargaContent) hargaContent.innerHTML =
                '<p class="text-sm text-gray-500"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat harga...</p>';
            if (stepHarga) stepHarga.classList.remove('hidden');

            var periodeSel = document.getElementById('periode_harga_key');
            var periodeOpt = periodeSel ? periodeSel.options[periodeSel.selectedIndex] : null;
            var params = new URLSearchParams({
                keberangkatan_id: flowSelectedKeberangkatanId,
                kota_asal_id: flowSelectedKotaId,
                bulan_harga: periodeOpt ? periodeOpt.dataset.bulan : '',
                tahun_harga: periodeOpt ? periodeOpt.dataset.tahun : ''
            });
            fetch("{{ route('transaksional.keluarga.flow.harga') }}?" + params.toString())
                .then(r => r.json())
                .then(json => {
                    flowHargaData = json;
                    if (!json || !json.success) {
                        if (hargaContent) hargaContent.innerHTML = '<p class="text-sm text-red-600">' + (json && json
                            .error ? json.error : 'Harga tidak tersedia.') + '</p>';
                        return;
                    }
                    renderHarga(json);
                })
                .catch(err => {
                    console.error(err);
                    if (hargaContent) hargaContent.innerHTML =
                    '<p class="text-sm text-red-600">Gagal memuat harga.</p>';
                });
        }

        function renderHarga(data) {
            var hargaContent = document.getElementById('hargaContent');
            if (!hargaContent) return;
            var hb = data.harga_bulanan || {};
            var kuotaHtml = hb.is_unlimited ?
                '<div class="text-xs text-green-600">Kuota unlimited</div>' :
                '<div class="text-xs text-gray-600">Sisa kuota: ' + (hb.sisa_kuota >= 0 ? hb.sisa_kuota : '-') + '</div>';
            var fullHtml = hb.is_full ? '<div class="text-xs text-red-600 font-semibold">⚠ Kuota penuh</div>' : '';

            hargaContent.innerHTML =
                '<div class="space-y-2">' +
                '<div class="flex justify-between"><span class="text-gray-600">Produk</span><span class="font-medium">' + (
                    data.produk ? data.produk.nama_produk : '-') + '</span></div>' +
                '<div class="flex justify-between"><span class="text-gray-600">Bulan Keberangkatan</span><span class="font-medium">' +
                flowSelectedBulanLabel + '</span></div>' +
                '<div class="flex justify-between"><span class="text-gray-600">Periode Harga</span><span class="font-medium">' +
                flowSelectedPeriodeLabel + '</span></div>' +
                '<div class="flex justify-between"><span class="text-gray-600">Kota Asal</span><span class="font-medium">' +
                flowSelectedKotaNama + '</span></div>' +
                '<div class="flex justify-between border-t pt-2"><span class="text-gray-600">Harga / Pax</span><span class="font-bold text-yellow-600 text-lg">' +
                (hb.harga_formatted || 'Rp 0') + '</span></div>' +
                kuotaHtml + fullHtml +
                '</div>';

            // Set hidden input
            document.getElementById('bulan_keberangkatan_hidden').value = data.keberangkatan ? data.keberangkatan.bulan :
            '';
            document.getElementById('tahun_keberangkatan_hidden').value = data.keberangkatan ? data.keberangkatan.tahun :
            '';
            document.getElementById('bulan_harga_hidden').value = hb.bulan || '';
            document.getElementById('tahun_harga_hidden').value = hb.tahun || '';
            document.getElementById('id_produk_keberangkatan_hidden').value = data.keberangkatan ? data.keberangkatan.id :
                '';
            document.getElementById('id_produk_harga_bulanan_hidden').value = hb.id || '';
            document.getElementById('harga_default_hidden').value = hb.harga || 0;
        }

        /* ============================================================
         * UPGRADE HOTEL KELUARGA
         * ============================================================ */
        function toggleUpgradeKeluarga() {
            document.getElementById('upgradeKeluargaContainer').classList.toggle('hidden');
        }

        function toggleHotelDetailKeluarga(hotelId) {
            var cb = document.querySelector(`.upgrade-hotel-checkbox[data-scope="keluarga"][data-hotel-id="${hotelId}"]`);
            var container = document.getElementById(`hotelDetailContainer-keluarga-${hotelId}`);
            if (!cb || !container) return;
            if (cb.checked) {
                container.classList.remove('hidden');
                loadKamars('keluarga', hotelId, container);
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
            container.querySelectorAll('.kamar-jumlah-pax').forEach(inp => inp.value = jumlah);
            var total = 0;
            container.querySelectorAll('.hotel-upgrade-item').forEach(h => {
                if (!h.querySelector('.upgrade-hotel-checkbox')?.checked) return;
                var sub = 0;
                h.querySelectorAll('.kamar-item').forEach(item => sub += hitungSubtotal(item, jumlah));
                var hid = h.dataset.hotelId;
                var subEl = container.querySelector('.subtotal-hotel-keluarga-' + hid);
                if (subEl) subEl.textContent = 'Rp ' + sub.toLocaleString('id-ID');
                total += sub;
            });
            var totalEl = document.getElementById('totalUpgradeKeluarga');
            if (totalEl) totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
            var per = jumlah > 0 ? Math.round(total / jumlah) : 0;
            var perEl = document.getElementById('perJamaahUpgradeKeluarga');
            if (perEl) perEl.textContent = 'Rp ' + per.toLocaleString('id-ID');
        }

        /* ============================================================
         * UPGRADE HOTEL JAMAAH (per jamaah)
         * ============================================================ */
        function toggleUpgradeJamaah(index) {
            var c = document.getElementById('upgradeJamaahContainer-' + index);
            if (c) c.classList.toggle('hidden');
        }

        function toggleHotelDetailJamaah(jamaahIndex, hotelId) {
            var cb = document.querySelector(
                `.upgrade-hotel-checkbox[data-scope="jamaah-${jamaahIndex}"][data-hotel-id="${hotelId}"]`);
            var container = document.getElementById(`hotelDetailContainer-${jamaahIndex}-${hotelId}`);
            if (!cb || !container) return;
            if (cb.checked) {
                container.classList.remove('hidden');
                loadKamars('jamaah-' + jamaahIndex, hotelId, container);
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
            container.querySelectorAll('.kamar-jumlah-pax').forEach(inp => inp.value = 1);
            var total = 0;
            container.querySelectorAll('.hotel-upgrade-item').forEach(h => {
                if (!h.querySelector('.upgrade-hotel-checkbox')?.checked) return;
                var sub = 0;
                h.querySelectorAll('.kamar-item').forEach(item => sub += hitungSubtotal(item, 1));
                var hid = h.dataset.hotelId;
                var subEl = container.querySelector(`.subtotal-hotel-jamaah-${index}-${hid}`);
                if (subEl) subEl.textContent = 'Rp ' + sub.toLocaleString('id-ID');
                total += sub;
            });
            var totalEl = document.getElementById('totalUpgradeJamaah-' + index);
            if (totalEl) totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        /* ============================================================
         * HELPER SUBTOTAL & HIDDEN
         * ============================================================ */
        function hitungSubtotal(item, defaultPax) {
            var cb = item.querySelector('.kamar-checkbox');
            if (!cb || !cb.checked) return 0;
            var harga = parseInt((item.querySelector('.kamar-harga-pax').value || '').replace(/^Rp\s*/, '').replace(/\./g,
                '')) || 0;
            var pax = parseInt(item.querySelector('.kamar-jumlah-pax').value) || defaultPax;
            var sub = harga * pax;
            var preview = item.querySelector('.subtotal-value');
            if (preview) preview.textContent = 'Rp ' + sub.toLocaleString('id-ID');
            return sub;
        }

        function loadKamars(scope, hotelId, container) {
            container.innerHTML =
                '<div class="text-xs text-gray-400 text-center py-2"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat tipe kamar...</div>';
            fetch(`{{ url('/transaksional/keluarga/get-kamars-by-hotel') }}/${hotelId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.count === 0) {
                        container.innerHTML =
                            '<div class="text-xs text-gray-400 text-center py-2">Hotel belum memiliki data kamar.</div>';
                        return;
                    }
                    var jumlah = document.querySelectorAll('.jamaah-row').length;
                    var defaultPax = scope === 'keluarga' ? jumlah : 1;

                    container.innerHTML = '<div class="grid grid-cols-1 gap-2">' + data.html + '</div>' +
                        `<div class="mt-1 flex items-center justify-between bg-orange-50 rounded px-2 py-1">
                            <span class="text-[10px] font-medium text-gray-600">Subtotal hotel ini:</span>
                            <span class="text-xs font-bold text-orange-600 subtotal-hotel-${scope}-${hotelId}">Rp 0</span>
                        </div>`;

                    container.querySelectorAll('.kamar-jumlah-pax').forEach(inp => inp.value = defaultPax);

                    container.querySelectorAll('.kamar-checkbox').forEach(cb => {
                        cb.addEventListener('change', () => {
                            var p = cb.closest('.kamar-item');
                            p.querySelectorAll('input:not(.kamar-checkbox)').forEach(inp => {
                                inp.disabled = !cb.checked;
                                inp.classList.toggle('opacity-50', !cb.checked);
                                inp.classList.toggle('bg-gray-50', !cb.checked);
                            });
                            updateHidden(scope, hotelId, container);
                            recalc(scope);
                        });
                    });
                    container.querySelectorAll('.kamar-harga-pax').forEach(inp => {
                        inp.addEventListener('change', () => {
                            updateHidden(scope, hotelId, container);
                            recalc(scope);
                        });
                        inp.addEventListener('keyup', () => {
                            updateHidden(scope, hotelId, container);
                            recalc(scope);
                        });
                    });
                })
                .catch(err => {
                    console.error(err);
                    container.innerHTML =
                    '<div class="text-xs text-red-500 text-center py-2">Gagal memuat kamar.</div>';
                });
        }

        function recalc(scope) {
            if (scope === 'keluarga') updateTotalUpgradeKeluarga();
            else if (scope.startsWith('jamaah-')) {
                var idx = parseInt(scope.replace('jamaah-', ''));
                updateTotalUpgradeJamaah(idx);
            }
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
                prefix = `jamaahs[${idx}][upgrade_hotels]`;
                defaultPax = 1;
            }
            if (!parentForm) return;
            var total = 0;
            container.querySelectorAll('.kamar-item').forEach(item => {
                var cb = item.querySelector('.kamar-checkbox');
                if (!cb || !cb.checked) return;
                var harga = parseInt((item.querySelector('.kamar-harga-pax').value || '').replace(/^Rp\s*/, '')
                    .replace(/\./g, '')) || 0;
                var pax = parseInt(item.querySelector('.kamar-jumlah-pax').value) || defaultPax;
                total += harga * pax;
                var key = `${prefix}[${hotelId}_${cb.value}]`;
                var grp = document.createElement('div');
                grp.className = 'upgrade-hidden-group';
                grp.dataset.scope = scope;
                grp.dataset.hotelId = hotelId;
                grp.innerHTML = `
                    <input type="hidden" name="${key}[id_hotel]" value="${hotelId}">
                    <input type="hidden" name="${key}[id_kamar]" value="${cb.value}">
                    <input type="hidden" name="${key}[tipe_kamar]" value="${cb.dataset.tipe}">
                    <input type="hidden" name="${key}[jumlah_pax]" value="${pax}">
                    <input type="hidden" name="${key}[harga_per_pax]" value="${harga}">
                `;
                parentForm.appendChild(grp);
            });
            var subEl = container.querySelector(`.subtotal-hotel-${scope}-${hotelId}`);
            if (subEl) subEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        function removeUpgradeHidden(scope, hotelId) {
            var parentForm = null;
            if (scope === 'keluarga') parentForm = document.getElementById('keluargaForm');
            else {
                var idx = parseInt(scope.replace('jamaah-', ''));
                parentForm = document.getElementById('jamaah-row-' + idx);
            }
            if (!parentForm) return;
            parentForm.querySelectorAll(`.upgrade-hidden-group[data-scope="${scope}"][data-hotel-id="${hotelId}"]`).forEach(
                el => el.remove());
        }

        /* ============================================================
         * TEMPLATE JAMAAH ROW
         * ============================================================ */
        function buildJamaahRow(index) {
            var data = window.__KELUARGA_DATA__;

            var hotelOpts = '';
            (data.hotelOptions || []).forEach(function(h) {
                hotelOpts +=
                    '<div class="hotel-upgrade-item border border-gray-200 rounded-lg" data-hotel-id="' + h
                    .id_hotel + '" data-scope="jamaah-' + index + '">' +
                    '<label class="flex items-center gap-2 p-2 cursor-pointer hover:bg-gray-50 rounded-t-lg">' +
                    '<input type="checkbox" class="upgrade-hotel-checkbox w-4 h-4 text-orange-500 border-gray-300 rounded focus:ring-orange-500" ' +
                    'data-hotel-id="' + h.id_hotel + '" data-scope="jamaah-' + index + '" ' +
                    'onchange="toggleHotelDetailJamaah(' + index + ', ' + h.id_hotel + ')">' +
                    '<div class="flex-1">' +
                    '<p class="text-sm font-medium text-gray-700">' + (h.nama_hotel || '') + '</p>' +
                    '<p class="text-xs text-gray-500"><i class="fas fa-map-marker-alt mr-1"></i> ' + (h.kota ||
                    '-') + (h.bintang_text ? ' · ' + h.bintang_text : '') + '</p>' +
                    '</div>' +
                    '</label>' +
                    '<div id="hotelDetailContainer-' + index + '-' + h.id_hotel +
                    '" class="hidden border-t border-gray-100 p-2 space-y-2">' +
                    '<div class="text-xs text-gray-400 text-center py-2"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat tipe kamar...</div>' +
                    '</div>' +
                    '</div>';
            });

            var hubunganOpts = '';
            (data.hubunganOptions || []).forEach(function(o) {
                hubunganOpts += '<option value="' + o + '">' + o + '</option>';
            });

            var kotaOpts = '';
            (data.kotaAsals || []).forEach(function(k) {
                kotaOpts += '<option value="' + k.nama_kota + '" data-pulau="' + (k.pulau || '') +
                    '" data-bandara="' + (k.bandara_terdekat || '') + '">' + k.nama_kota + ' - ' + (k.provinsi ||
                        '') + '</option>';
            });

            return `
                <div class="jamaah-row bg-gray-50 rounded-xl p-4 mb-3 border border-gray-200" id="jamaah-row-${index}">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-medium text-gray-700">Jamaah #${index + 1}</span>
                        <button type="button" onclick="removeJamaah(this)" class="text-red-500 hover:text-red-700 text-sm">
                            <i class="fas fa-times"></i> Hapus
                        </button>
                    </div>

                    <input type="hidden" name="jamaahs[${index}][id_jamaah]" value="">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input type="text" name="jamaahs[${index}][nama_lengkap]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm wajib-jamaah" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">NIK <span class="text-red-500">*</span></label>
                            <input type="text" name="jamaahs[${index}][nik]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm wajib-jamaah" placeholder="16 digit NIK" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Nama Ayah <span class="text-red-500">*</span></label>
                            <input type="text" name="jamaahs[${index}][nama_ayah]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm wajib-jamaah" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Pekerjaan <span class="text-red-500">*</span></label>
                            <input type="text" name="jamaahs[${index}][pekerjaan]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm wajib-jamaah" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Jenis Kelamin <span class="text-red-500">*</span></label>
                            <select name="jamaahs[${index}][jenis_kelamin]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm wajib-jamaah" required>
                                <option value="">-- Pilih --</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Status Kawin <span class="text-red-500">*</span></label>
                            <select name="jamaahs[${index}][status_kawin]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm wajib-jamaah" required>
                                <option value="">-- Pilih --</option>
                                <option value="Belum Kawin">Belum Kawin</option>
                                <option value="Kawin">Kawin</option>
                                <option value="Cerai Hidup">Cerai Hidup</option>
                                <option value="Cerai Mati">Cerai Mati</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">WhatsApp <span class="text-red-500">*</span></label>
                            <input type="text" name="jamaahs[${index}][wa]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm wajib-jamaah" placeholder="08xxxxxxxxxx" required>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Tempat Lahir <span class="text-red-500">*</span></label>
                            <input type="text" name="jamaahs[${index}][tempat_lahir]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm wajib-jamaah" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Tanggal Lahir</label>
                            <input type="date" name="jamaahs[${index}][tanggal_lahir]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm">
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-t border-gray-200">
                        <h6 class="text-xs font-semibold text-gray-700 mb-2 flex items-center">
                            <i class="fas fa-map-marker-alt text-yellow-500 mr-1.5"></i> Alamat Domisili
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Hubungan Keluarga</label>
                                <select name="jamaahs[${index}][hubungan_keluarga]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm">
                                    <option value="">-- Pilih Hubungan --</option>
                                    ${hubunganOpts}
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Alamat</label>
                                <input type="text" name="jamaahs[${index}][alamat]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="Jl. / RT / RW / No.">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Provinsi</label>
                                <input type="text" name="jamaahs[${index}][provinsi]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="Contoh: Jawa Barat">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Kota / Kabupaten</label>
                                <input type="text" name="jamaahs[${index}][kota_kabupaten]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="Kota/Kabupaten">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Kecamatan</label>
                                <input type="text" name="jamaahs[${index}][kecamatan]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="Kecamatan">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Kelurahan / Desa</label>
                                <input type="text" name="jamaahs[${index}][kelurahan]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="Kelurahan/Desa">
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-t border-gray-200">
                        <div class="bg-blue-50 rounded-lg p-3 border border-blue-100">
                            <h6 class="text-xs font-semibold text-blue-700 mb-2 flex items-center">
                                <i class="fas fa-plane text-blue-500 mr-1.5"></i> Keberangkatan (Kota Asal Jamaah)
                            </h6>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Kota Asal</label>
                                    <select name="jamaahs[${index}][kota_asal]" class="kota-asal-select w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-white">
                                        <option value="">-- Pilih Kota Asal --</option>
                                        ${kotaOpts}
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Pulau</label>
                                    <input type="text" name="jamaahs[${index}][pulau]" class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-white text-sm cursor-not-allowed" readonly placeholder="Otomatis">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Bandara Keberangkatan</label>
                                    <input type="text" name="jamaahs[${index}][bandara_keberangkatan]" class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-white text-sm cursor-not-allowed" readonly placeholder="Otomatis">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-t border-gray-200">
                        <h6 class="text-xs font-semibold text-gray-700 mb-2 flex items-center">
                            <i class="fas fa-passport text-yellow-500 mr-1.5"></i> Passport & Dokumen
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Nomor Paspor</label>
                                <input type="text" name="jamaahs[${index}][nomor_paspor]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer mt-6">
                                    <input type="checkbox" name="jamaahs[${index}][is_kepala_keluarga]" value="1" class="w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500">
                                    <span>Kepala Keluarga / Kelompok</span>
                                </label>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Tanggal Terbit Paspor</label>
                                <input type="date" name="jamaahs[${index}][paspor_terbit]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Tanggal Berakhir Paspor</label>
                                <input type="date" name="jamaahs[${index}][paspor_expired]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Diterbitkan Di</label>
                                <input type="text" name="jamaahs[${index}][paspor_diterbitkan_di]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="Kota/Negara">
                            </div>
                        </div>

                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <div class="mb-3">
                                <label class="block text-xs font-medium text-gray-600 mb-1.5">Apakah ada Pembuatan Passport? <span class="text-red-500">*</span></label>
                                <div class="inline-flex rounded-lg overflow-hidden border border-gray-300">
                                    <button type="button" onclick="setPembuatanPassport(${index}, 1)" id="btnYa-${index}" class="px-6 py-2 text-sm font-medium bg-white text-gray-600 hover:bg-gray-50 transition-colors">
                                        <i class="fas fa-check mr-1"></i> YA
                                    </button>
                                    <button type="button" onclick="setPembuatanPassport(${index}, 0)" id="btnTidak-${index}" class="px-6 py-2 text-sm font-medium bg-red-500 text-white transition-colors border-l border-gray-300">
                                        <i class="fas fa-times mr-1"></i> TIDAK
                                    </button>
                                </div>
                                <input type="hidden" name="jamaahs[${index}][is_pembuatan_passport]" id="is_pembuatan_passport-${index}" value="0">
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Pembayaran Passport</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rp</span>
                                        <input type="text" name="jamaahs[${index}][pendampingan_fee]" value="0"
                                            oninput="formatRupiah(this); updateTotalPendampingan(${index})"
                                            onfocus="handleZeroFocus(this)" onblur="handleZeroBlur(this)"
                                            class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="0">
                                    </div>
                                </div>
                                <div id="feePetugasContainer-${index}" class="hidden">
                                    <label class="block text-xs font-medium text-gray-600 mb-1">Pendapatan Perusahaan</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rp</span>
                                        <input type="text" name="jamaahs[${index}][pendampingan_fee_petugas]" id="pendampingan_fee_petugas-${index}" value="0"
                                            oninput="formatRupiah(this); updateTotalPendampingan(${index})"
                                            onfocus="handleZeroFocus(this)" onblur="handleZeroBlur(this)"
                                            class="w-full pl-8 pr-3 py-2 border border-gray-200 rounded-lg text-sm" placeholder="0">
                                    </div>
                                </div>
                            </div>

                            <div class="mt-2 text-xs text-gray-500">
                                Total Pembuatan Passport:
                                <span class="font-bold text-blue-600" id="total-pendampingan-${index}">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-t border-gray-200">
                        <div class="flex items-center justify-between mb-2">
                            <h6 class="text-xs font-semibold text-gray-700 flex items-center">
                                <i class="fas fa-hotel text-orange-500 mr-1.5"></i> Upgrade Hotel & Kamar Jamaah
                                <span class="ml-2 text-[10px] text-gray-400 font-normal">(opsional · khusus jamaah ini)</span>
                            </h6>
                            <button type="button" onclick="toggleUpgradeJamaah(${index})" class="text-xs text-blue-500 hover:text-blue-700 font-medium">
                                <i class="fas fa-plus mr-1"></i> Atur Hotel
                            </button>
                        </div>

                        <div id="upgradeJamaahContainer-${index}" class="hidden bg-orange-50 rounded-lg p-3 border border-orange-200">
                            <p class="text-xs text-orange-700 mb-2"><i class="fas fa-info-circle mr-1"></i> Biaya upgrade ini hanya dibebankan ke jamaah ini.</p>
                            <div class="max-h-64 overflow-y-auto border border-gray-200 rounded-lg bg-white p-2 space-y-2">
                                ${hotelOpts}
                            </div>
                            <div class="mt-2 flex items-center justify-between bg-white rounded-lg border border-orange-200 px-3 py-2">
                                <span class="text-xs font-medium text-gray-700"><i class="fas fa-calculator mr-1 text-orange-500"></i> Total Upgrade Jamaah:</span>
                                <span id="totalUpgradeJamaah-${index}" class="text-sm font-bold text-orange-600">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mt-3 pt-3 border-t border-gray-200">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">File KTP/KK</label>
                            <input type="file" name="jamaahs[${index}][file_ktp_kk]" accept=".pdf,.jpg,.jpeg,.png" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm">
                            <p class="text-xs text-gray-400 mt-1">PDF/JPG/PNG Max 2MB</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">File Vaksin</label>
                            <input type="file" name="jamaahs[${index}][file_vaksin]" accept=".pdf,.jpg,.jpeg,.png" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm">
                            <p class="text-xs text-gray-400 mt-1">PDF/JPG/PNG Max 2MB</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">File Visa</label>
                            <input type="file" name="jamaahs[${index}][file_visa]" accept=".pdf,.jpg,.jpeg,.png" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm">
                            <p class="text-xs text-gray-400 mt-1">PDF/JPG/PNG Max 2MB</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">File Paspor</label>
                            <input type="file" name="jamaahs[${index}][file_paspor]" accept=".pdf,.jpg,.jpeg,.png" class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm">
                            <p class="text-xs text-gray-400 mt-1">PDF/JPG/PNG Max 2MB</p>
                        </div>
                    </div>
                </div>
            `;
        }

        function addJamaah() {
            var container = document.getElementById('jamaahContainer');
            var wrapper = document.createElement('div');
            wrapper.innerHTML = buildJamaahRow(JAMAHA_INDEX);
            var row = wrapper.firstElementChild;
            container.appendChild(row);
            JAMAHA_INDEX++;
            updateFeeAgentPerJamaah();
            hitungDiskonKelompok();
            updateTotalUpgradeKeluarga();
        }

        function removeJamaah(btn) {
            var rows = document.querySelectorAll('.jamaah-row');
            if (rows.length <= 1) {
                alert('Minimal harus ada 1 jamaah.');
                return;
            }
            btn.closest('.jamaah-row').remove();
            updateFeeAgentPerJamaah();
            hitungDiskonKelompok();
            updateTotalUpgradeKeluarga();
        }

        /* ============================================================
         * EVENT BINDINGS + INIT
         * ============================================================ */
        document.addEventListener('DOMContentLoaded', function() {
            // Generate jamaah row #1
            addJamaah();

            // Flow
            loadFlowProduk();

            var produkEl = document.getElementById('produk_paket');
            if (produkEl) produkEl.addEventListener('change', onFlowProdukChange);

            var bulanEl = document.getElementById('bulan_keberangkatan_key');
            if (bulanEl) bulanEl.addEventListener('change', onFlowBulanChange);

            var periodeEl = document.getElementById('periode_harga_key');
            if (periodeEl) periodeEl.addEventListener('change', onFlowPeriodeChange);

            var kotaEl = document.getElementById('kota_asal_default');
            if (kotaEl) kotaEl.addEventListener('change', onFlowKotaChange);

            var diskonEl = document.getElementById('id_diskon');
            if (diskonEl) diskonEl.addEventListener('change', hitungDiskonKelompok);

            // Event delegation untuk kota asal jamaah (dinamis)
            document.addEventListener('change', function(e) {
                if (e.target.classList && e.target.classList.contains('kota-asal-select')) {
                    var opt = e.target.options[e.target.selectedIndex];
                    var row = e.target.closest('.jamaah-row');
                    if (row) {
                        var pulau = row.querySelector('input[name$="[pulau]"]');
                        var bandara = row.querySelector('input[name$="[bandara_keberangkatan]"]');
                        if (pulau) pulau.value = opt.dataset.pulau || '';
                        if (bandara) bandara.value = opt.dataset.bandara || '';
                    }
                }
            });

            // Clear error saat input diisi
            document.addEventListener('input', function(e) {
                if (e.target.classList && e.target.classList.contains('wajib-jamaah') && e.target.value
                    .trim() !== '') {
                    e.target.classList.remove('border-red-500', 'ring-2', 'ring-red-300');
                    e.target.classList.add('border-gray-200');
                }
            });

            // Submit handler
            var form = document.getElementById('keluargaForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (!validateFlowKeluarga()) {
                        e.preventDefault();
                        return false;
                    }
                    if (!validateJamaah()) {
                        e.preventDefault();
                        return false;
                    }

                    // Format angka
                    ['fee_agent'].forEach(function(id) {
                        var el = document.getElementById(id);
                        if (el) el.value = (el.value.replace(/\./g, '') || '0');
                    });

                    // Cek kuota penuh
                    if (flowHargaData && flowHargaData.success && flowHargaData.harga_bulanan &&
                        flowHargaData.harga_bulanan.is_full) {
                        e.preventDefault();
                        alert('⚠️ Kuota bulan/tahun yang dipilih sudah PENUH! Silakan pilih periode lain.');
                        return false;
                    }
                });
            }
        });
    </script>
@endpush
