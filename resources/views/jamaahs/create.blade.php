@extends('layouts.app')

@section('title', 'Tambah Jamaah - Arrum Tour')
@section('page-title', 'Tambah Jamaah')

@section('breadcrumb')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <a href="{{ route('transaksional.jamaah.index') }}" class="text-gray-500 hover:text-yellow-600">Transaksional</a>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <a href="{{ route('transaksional.jamaah.index') }}" class="text-gray-500 hover:text-yellow-600">Jamaah</a>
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
                <h5 class="text-sm font-semibold text-gray-700">Form Tambah Jamaah</h5>
                <p class="text-xs text-gray-400 mt-0.5">Lengkapi data jamaah dengan benar</p>
            </div>

            <form action="{{ route('transaksional.jamaah.store') }}" method="POST" id="jamaahForm"
                enctype="multipart/form-data">
                @csrf

                <div class="p-6 space-y-6">
                    <!-- Informasi Pribadi -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-user text-yellow-500 mr-2"></i> Informasi Pribadi
                            <span class="ml-2 text-xs text-red-500 font-normal">(semua wajib diisi)</span>
                        </h6>
                        <div id="infoPribadiError" class="hidden mb-3 bg-red-50 border border-red-200 rounded-xl p-3">
                            <p class="text-sm text-red-600 flex items-start">
                                <i class="fas fa-exclamation-triangle mt-0.5 mr-2"></i>
                                <span id="infoPribadiErrorText">Lengkapi semua field Informasi Pribadi yang wajib
                                    diisi.</span>
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Lengkap <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="nama_lengkap" id="nama_lengkap"
                                    value="{{ old('nama_lengkap') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    required>
                                @error('nama_lengkap')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">NIK <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="nik" id="nik" value="{{ old('nik') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    placeholder="16 digit NIK" required>
                                @error('nik')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Ayah <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="nama_ayah" id="nama_ayah" value="{{ old('nama_ayah') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    required>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Pekerjaan <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="pekerjaan" id="pekerjaan" value="{{ old('pekerjaan') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Jenis Kelamin <span
                                        class="text-red-500">*</span></label>
                                <select name="jenis_kelamin" id="jenis_kelamin"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    required>
                                    <option value="">Pilih</option>
                                    <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki
                                    </option>
                                    <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Status Kawin <span
                                        class="text-red-500">*</span></label>
                                <select name="status_kawin" id="status_kawin"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    required>
                                    <option value="">Pilih Status</option>
                                    @foreach (['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'] as $sk)
                                        <option value="{{ $sk }}"
                                            {{ old('status_kawin') == $sk ? 'selected' : '' }}>{{ $sk }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('status_kawin')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">WhatsApp <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="wa" id="wa" value="{{ old('wa') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    placeholder="08xxxxxxxxxx" required>
                                @error('wa')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Tempat Lahir <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="tempat_lahir" id="tempat_lahir"
                                    value="{{ old('tempat_lahir') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    required>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Lahir <span
                                        class="text-red-500">*</span></label>
                                <input type="date" name="tanggal_lahir" id="tanggal_lahir"
                                    value="{{ old('tanggal_lahir') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    required>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Alamat <span
                                    class="text-red-500">*</span></label>
                            <textarea name="alamat" id="alamat" rows="2"
                                class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                required>{{ old('alamat') }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Provinsi <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="provinsi" id="provinsi" value="{{ old('provinsi') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    placeholder="Contoh: Jawa Barat" required>
                                @error('provinsi')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Kota / Kabupaten <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="kota_kabupaten" id="kota_kabupaten"
                                    value="{{ old('kota_kabupaten') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    placeholder="Contoh: Kota Bandung" required>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Kecamatan <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="kecamatan" id="kecamatan" value="{{ old('kecamatan') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    placeholder="Contoh: Cibeunying Kaler" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Kelurahan / Desa <span
                                        class="text-red-500">*</span></label>
                                <input type="text" name="kelurahan" id="kelurahan" value="{{ old('kelurahan') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm wajib-pribadi"
                                    placeholder="Contoh: Cigadung" required>
                            </div>
                        </div>
                    </div>

                    <!-- Informasi Passport -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-passport text-yellow-500 mr-2"></i> Informasi Passport
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nomor Passport</label>
                                <input type="text" name="nomor_paspor" value="{{ old('nomor_paspor') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Terbit
                                    Passport</label>
                                <input type="date" name="paspor_terbit" value="{{ old('paspor_terbit') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Tanggal Berakhir
                                    Passport</label>
                                <input type="date" name="paspor_expired" value="{{ old('paspor_expired') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Diterbitkan Di</label>
                                <input type="text" name="paspor_diterbitkan_di"
                                    value="{{ old('paspor_diterbitkan_di') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                    placeholder="Kota/Negara">
                            </div>
                        </div>
                    </div>

                    <!-- Informasi Produk & Keberangkatan -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-plane text-yellow-500 mr-2"></i> Informasi Produk & Keberangkatan
                        </h6>

                        <div id="flowProdukError" class="hidden mb-3 bg-red-50 border border-red-200 rounded-xl p-3">
                            <p class="text-sm text-red-600 flex items-start">
                                <i class="fas fa-exclamation-triangle mt-0.5 mr-2"></i>
                                <span id="flowProdukErrorText">Lengkapi langkah produk & keberangkatan.</span>
                            </p>
                        </div>

                        <div class="space-y-4">
                            {{-- STEP 1: PRODUK --}}
                            <div class="border rounded-xl p-4 bg-white">
                                <div class="flex items-center gap-2 mb-2">
                                    <span
                                        class="w-6 h-6 rounded-full bg-yellow-500 text-white text-xs flex items-center justify-center font-bold">1</span>
                                    <label class="font-semibold text-sm text-gray-700">Pilih Produk <span
                                            class="text-red-500">*</span></label>
                                </div>
                                <select name="produk_paket" id="produk_paket"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                    required>
                                    <option value="">-- Pilih Produk Paket --</option>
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

                            {{-- STEP 2: BULAN KEBERANGKATAN --}}
                            <div id="stepBulan" class="border rounded-xl p-4 bg-white hidden">
                                <div class="flex items-center gap-2 mb-2">
                                    <span
                                        class="w-6 h-6 rounded-full bg-yellow-500 text-white text-xs flex items-center justify-center font-bold">2</span>
                                    <label class="font-semibold text-sm text-gray-700">Pilih Bulan Keberangkatan <span
                                            class="text-red-500">*</span></label>
                                </div>
                                <select id="bulan_keberangkatan_key"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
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
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                                    <option value="">-- Pilih Periode Harga --</option>
                                </select>
                                <p id="loadingPeriode" class="text-xs text-gray-500 mt-1 hidden"><i
                                        class="fas fa-spinner fa-spin mr-1"></i> Memuat periode harga...</p>
                                <p id="emptyPeriode" class="text-xs text-red-500 mt-1 hidden">Tidak ada periode harga
                                    untuk keberangkatan ini.</p>
                            </div>

                            {{-- STEP 4: KOTA ASAL --}}
                            <div id="stepKota" class="border rounded-xl p-4 bg-white hidden">
                                <div class="flex items-center gap-2 mb-2">
                                    <span
                                        class="w-6 h-6 rounded-full bg-yellow-500 text-white text-xs flex items-center justify-center font-bold">4</span>
                                    <label class="font-semibold text-sm text-gray-700">Pilih Kota Asal <span
                                            class="text-red-500">*</span></label>
                                </div>
                                <select name="kota_asal" id="kota_asal"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                                    <option value="">-- Pilih Kota Asal --</option>
                                </select>
                                <p id="loadingKota" class="text-xs text-gray-500 mt-1 hidden"><i
                                        class="fas fa-spinner fa-spin mr-1"></i> Memuat kota...</p>
                                @error('kota_asal')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- STEP 5: HARGA --}}
                            <div id="stepHarga" class="border-2 border-yellow-400 rounded-xl p-4 bg-yellow-50 hidden">
                                <div class="flex items-center gap-2 mb-3">
                                    <span
                                        class="w-6 h-6 rounded-full bg-green-500 text-white text-xs flex items-center justify-center font-bold">5</span>
                                    <label class="font-semibold text-sm text-gray-700">Harga</label>
                                </div>
                                <div id="hargaContent" class="space-y-2 text-sm"></div>
                            </div>

                            <div id="placeholder-belum-pilih"
                                class="bg-gray-50 rounded-xl p-4 border border-gray-200 text-center">
                                <p class="text-sm text-gray-400"><i class="fas fa-info-circle mr-1"></i> Pilih produk
                                    paket terlebih dahulu</p>
                            </div>
                        </div>

                        <input type="hidden" name="pulau" id="pulau" value="{{ old('pulau') }}">
                        <input type="hidden" name="bandara_keberangkatan" id="bandara_keberangkatan"
                            value="{{ old('bandara_keberangkatan') }}">
                        <input type="hidden" name="bulan_keberangkatan" id="bulan_keberangkatan_hidden"
                            value="{{ old('bulan_keberangkatan') }}">
                        <input type="hidden" name="tahun_keberangkatan" id="tahun_keberangkatan_hidden"
                            value="{{ old('tahun_keberangkatan') }}">

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">ID Keberangkatan <span
                                    class="text-gray-400 text-xs">(otomatis)</span></label>
                            <input type="text" name="id_keberangkatan" id="id_keberangkatan"
                                value="{{ old('id_keberangkatan') }}"
                                class="w-full px-4 py-2 border border-gray-200 rounded-xl bg-gray-100 text-sm cursor-not-allowed"
                                readonly>
                            <p class="text-xs text-gray-400 mt-1"><i class="fas fa-info-circle mr-1"></i> Akan digenerate
                                otomatis</p>
                        </div>

                        @error('keberangkatan_data')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Agent & Pembuatan Passport -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-handshake text-yellow-500 mr-2"></i> Agent & Pembuatan Passport
                        </h6>

                        <div class="mb-4 bg-blue-50 rounded-xl p-4 border border-blue-100">
                            <h6 class="text-xs font-semibold text-blue-700 mb-3 flex items-center">
                                <i class="fas fa-user-tie text-blue-500 mr-1"></i> Agent
                            </h6>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Agent</label>
                                    <select name="agent_name" id="agent_name"
                                        class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                                        <option value="">-- Tanpa Agent --</option>
                                        @foreach ($agents as $agent)
                                            <option value="{{ $agent->name }}"
                                                {{ old('agent_name') == $agent->name ? 'selected' : '' }}>
                                                {{ $agent->name }}{{ $agent->phone ? ' - ' . $agent->phone : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('agent_name')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Fee Agent</label>
                                    <div class="relative">
                                        <span
                                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Rp</span>
                                        <input type="text" name="fee_agent" id="fee_agent"
                                            value="{{ old('fee_agent', 0) }}"
                                            class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                            placeholder="0" oninput="formatRupiah(this)" onfocus="clearZero(this)">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="bg-green-50 rounded-xl p-4 border border-green-100">
                            <h6 class="text-xs font-semibold text-green-700 mb-3 flex items-center">
                                <i class="fas fa-passport text-green-500 mr-1"></i> Pembuatan Passport
                            </h6>
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Apakah ada Pembuatan
                                    Passport? <span class="text-red-500">*</span></label>
                                <div class="flex items-center gap-6">
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="radio" name="is_pembuatan_passport" value="1"
                                            class="w-4 h-4 text-green-500 focus:ring-green-500"
                                            {{ old('is_pembuatan_passport') == '1' ? 'checked' : '' }}
                                            onchange="togglePembuatanPassport()">
                                        <span class="text-sm font-medium text-gray-700">YA</span>
                                    </label>
                                    <label class="inline-flex items-center gap-2 cursor-pointer">
                                        <input type="radio" name="is_pembuatan_passport" value="0"
                                            class="w-4 h-4 text-red-500 focus:ring-red-500"
                                            {{ old('is_pembuatan_passport', '0') == '0' ? 'checked' : '' }}
                                            onchange="togglePembuatanPassport()">
                                        <span class="text-sm font-medium text-gray-700">TIDAK</span>
                                    </label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Pembayaran Passport</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Rp</span>
                                    <input type="text" name="pendampingan_fee" id="pendampingan_fee"
                                        value="{{ old('pendampingan_fee', 0) }}"
                                        class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                        placeholder="0" oninput="formatRupiah(this); updateTotalPendampingan();"
                                        onfocus="clearZero(this)">
                                </div>
                            </div>
                            <div id="feePetugasContainer" class="mb-3 hidden">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Pendapatan Perusahaan</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Rp</span>
                                    <input type="text" name="pendampingan_fee_petugas" id="pendampingan_fee_petugas"
                                        value="{{ old('pendampingan_fee_petugas', 0) }}"
                                        class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                        placeholder="0" oninput="formatRupiah(this); updateTotalPendampingan();"
                                        onfocus="clearZero(this)">
                                </div>
                            </div>
                            <div class="mt-3 pt-3 border-t border-green-200">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm font-medium text-gray-700"><i
                                            class="fas fa-calculator text-green-500 mr-1"></i> Total Pembuatan Passport</p>
                                    <p class="text-sm font-bold text-blue-600" id="totalPendampinganDisplay">Rp 0</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- UPGRADE HOTEL -->
                    <div class="border-b border-gray-200 pb-4">
                        <div class="flex items-center justify-between mb-2">
                            <h6 class="text-sm font-semibold text-gray-700 flex items-center">
                                <i class="fas fa-hotel text-orange-500 mr-2"></i> Upgrade Hotel & Kamar
                                <span class="ml-2 text-xs text-gray-400 font-normal">(opsional)</span>
                            </h6>
                            <button type="button" onclick="toggleUpgradeHotel()"
                                class="text-xs text-blue-500 hover:text-blue-700 font-medium">
                                <i class="fas fa-plus mr-1"></i> Atur Hotel
                            </button>
                        </div>
                        <div id="upgradeHotelContainer"
                            class="hidden bg-orange-50 rounded-lg p-3 border border-orange-200">
                            <p class="text-xs text-orange-700 mb-2"><i class="fas fa-info-circle mr-1"></i> Biaya upgrade
                                hotel dihitung <strong>per pax</strong>.</p>
                            <div class="max-h-64 overflow-y-auto border border-gray-200 rounded-lg bg-white p-2 space-y-2">
                                @foreach ($hotelOptions as $hotel)
                                    <div class="hotel-upgrade-item border border-gray-200 rounded-lg"
                                        data-hotel-id="{{ $hotel->id_hotel }}">
                                        <label
                                            class="flex items-center gap-2 p-2 cursor-pointer hover:bg-gray-50 rounded-t-lg">
                                            <input type="checkbox"
                                                class="upgrade-hotel-checkbox w-4 h-4 text-orange-500 border-gray-300 rounded focus:ring-orange-500"
                                                data-hotel-id="{{ $hotel->id_hotel }}"
                                                onchange="toggleHotelDetail({{ $hotel->id_hotel }})">
                                            <div class="flex-1">
                                                <p class="text-sm font-medium text-gray-700">{{ $hotel->nama_hotel }}</p>
                                                <p class="text-xs text-gray-500"><i
                                                        class="fas fa-map-marker-alt mr-1"></i> {{ $hotel->kota ?? '-' }}
                                                </p>
                                            </div>
                                        </label>
                                        <div id="hotelDetailContainer-{{ $hotel->id_hotel }}"
                                            class="hidden border-t border-gray-100 p-2 space-y-2"></div>
                                    </div>
                                @endforeach
                            </div>
                            <div
                                class="mt-2 flex items-center justify-between bg-white rounded-lg border border-orange-200 px-3 py-2">
                                <span class="text-xs font-medium text-gray-700"><i
                                        class="fas fa-calculator mr-1 text-orange-500"></i> Total Upgrade Hotel:</span>
                                <span id="totalUpgradeHotel" class="text-sm font-bold text-orange-600">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Diskon -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-tags text-yellow-500 mr-2"></i> Diskon
                        </h6>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Pilih Diskon</label>
                                <select name="id_diskon" id="id_diskon"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                                    <option value="">-- Tanpa Diskon --</option>
                                    @foreach ($diskons as $diskon)
                                        <option value="{{ $diskon->id_diskon }}"
                                            {{ old('id_diskon') == $diskon->id_diskon ? 'selected' : '' }}>
                                            {{ $diskon->nama_diskon }} (-{{ $diskon->nilai_diskon_formatted }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Keterangan Diskon</label>
                                <input type="text" name="keterangan_diskon" value="{{ old('keterangan_diskon') }}"
                                    class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm"
                                    placeholder="Catatan diskon (opsional)">
                            </div>
                        </div>
                    </div>

                    <!-- Upload Dokumen -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-upload text-yellow-500 mr-2"></i> Upload Dokumen
                        </h6>
                        @foreach (['file_ktp_kk' => 'KTP/KK', 'file_vaksin' => 'Vaksin', 'file_visa' => 'Visa', 'file_paspor' => 'Passport'] as $field => $label)
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">File
                                    {{ $label }}</label>
                                <div class="flex items-center gap-4">
                                    <div class="flex-1">
                                        <input type="file" name="{{ $field }}" id="{{ $field }}"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm"
                                            onchange="previewFile(this, 'preview_{{ $field }}')">
                                        <p class="text-xs text-gray-400 mt-1">Format: PDF, JPG, PNG (Max 2MB)</p>
                                    </div>
                                    <div id="preview_{{ $field }}"
                                        class="hidden flex items-center gap-2 px-3 py-2 bg-green-50 rounded-lg border border-green-200">
                                    </div>
                                </div>
                                @error($field)
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <!-- Catatan Tambahan -->
                    <div class="border-b border-gray-200 pb-4">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-sticky-note text-yellow-500 mr-2"></i> Catatan Tambahan
                        </h6>
                        <textarea name="catatan_tambahan" rows="2" class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm">{{ old('catatan_tambahan') }}</textarea>
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-4">
                        <a href="{{ route('transaksional.jamaah.index') }}"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 text-sm font-medium">Batal</a>
                        <button type="submit"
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
        /* ==============================
         * STATE FLOW: Produk -> Bulan -> Periode Harga -> Kota -> Harga
         * ============================== */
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

        function formatRupiah(element) {
            let raw = element.value.replace(/[^,\d]/g, '');
            if (raw === '') {
                element.value = '';
                return;
            }
            raw = raw.replace(/^0+(?=\d)/, '');
            element.value = raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function clearZero(element) {
            if (element.value === '0' || element.value === '0.000' || element.value === '') element.value = '';
        }

        function formatRupiahKamar(input) {
            let v = input.value.replace(/[^,\d]/g, '').replace(/^Rp\s*/, '').replace(/\./g, '');
            if (v === '' || isNaN(v)) v = '0';
            input.value = 'Rp ' + parseInt(v).toLocaleString('id-ID');
        }

        function hitungSubtotalPax(item) {
            const cb = item.querySelector('.kamar-checkbox');
            if (!cb || !cb.checked) return 0;
            const hargaPerPax = parseInt((item.querySelector('.kamar-harga-pax').value || '').replace(/^Rp\s*/, '').replace(
                /\./g, '')) || 0;
            const jumlahPax = parseInt(item.querySelector('.kamar-jumlah-pax').value) || 1;
            const subtotal = hargaPerPax * jumlahPax;
            const previewEl = item.querySelector('.subtotal-value');
            if (previewEl) previewEl.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            return subtotal;
        }

        function validateInformasiPribadi() {
            var fields = document.querySelectorAll('.wajib-pribadi');
            var labels = {
                nama_lengkap: 'Nama Lengkap',
                nik: 'NIK',
                nama_ayah: 'Nama Ayah',
                pekerjaan: 'Pekerjaan',
                jenis_kelamin: 'Jenis Kelamin',
                status_kawin: 'Status Kawin',
                wa: 'WhatsApp',
                tempat_lahir: 'Tempat Lahir',
                tanggal_lahir: 'Tanggal Lahir',
                alamat: 'Alamat',
                provinsi: 'Provinsi',
                kota_kabupaten: 'Kota / Kabupaten',
                kecamatan: 'Kecamatan',
                kelurahan: 'Kelurahan / Desa'
            };
            var missing = [];
            fields.forEach(function(field) {
                if (!(field.value || '').trim()) {
                    field.classList.add('border-red-500', 'ring-2', 'ring-red-300');
                    field.classList.remove('border-gray-200');
                    if (labels[field.name]) missing.push(labels[field.name]);
                } else {
                    field.classList.remove('border-red-500', 'ring-2', 'ring-red-300');
                    field.classList.add('border-gray-200');
                }
            });
            var errorBox = document.getElementById('infoPribadiError');
            var errorText = document.getElementById('infoPribadiErrorText');
            if (missing.length > 0) {
                errorText.textContent = 'Field wajib belum diisi: ' + missing.join(', ') + '.';
                errorBox.classList.remove('hidden');
                var firstInvalid = document.querySelector('.wajib-pribadi.border-red-500');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    firstInvalid.focus();
                }
                return false;
            }
            errorBox.classList.add('hidden');
            return true;
        }

        function validateFlowProduk() {
            var errorBox = document.getElementById('flowProdukError');
            var errorText = document.getElementById('flowProdukErrorText');
            var missing = [];
            if (!flowSelectedProduk) missing.push('Produk');
            if (!flowSelectedKeberangkatanId) missing.push('Bulan Keberangkatan');
            if (!flowSelectedPeriodeKey) missing.push('Periode Harga');
            if (!flowSelectedKotaId) missing.push('Kota Asal');
            if (!flowHargaData || !flowHargaData.success) missing.push('Harga');
            if (missing.length > 0) {
                errorText.textContent = 'Field wajib belum diisi: ' + missing.join(', ') + '.';
                errorBox.classList.remove('hidden');
                var stepEl = document.getElementById('produk_paket');
                if (stepEl) stepEl.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                return false;
            }
            errorBox.classList.add('hidden');
            return true;
        }

        function togglePembuatanPassport() {
            var isYa = document.querySelector('input[name="is_pembuatan_passport"]:checked');
            var container = document.getElementById('feePetugasContainer');
            var petugasInput = document.getElementById('pendampingan_fee_petugas');
            if (isYa && isYa.value === '1') {
                container.classList.remove('hidden');
                container.style.display = 'block';
            } else {
                container.classList.add('hidden');
                container.style.display = 'none';
                if (petugasInput) petugasInput.value = '0';
            }
            updateTotalPendampingan();
        }

        function updateTotalPendampingan() {
            var feeInput = document.getElementById('pendampingan_fee');
            var petugasInput = document.getElementById('pendampingan_fee_petugas');
            var totalDisplay = document.getElementById('totalPendampinganDisplay');
            var isYa = document.querySelector('input[name="is_pembuatan_passport"]:checked');
            if (feeInput && totalDisplay) {
                var fee = parseInt(feeInput.value.replace(/\./g, '')) || 0;
                var petugas = (isYa && isYa.value === '1' && petugasInput) ? (parseInt(petugasInput.value.replace(/\./g,
                    '')) || 0) : 0;
                totalDisplay.textContent = 'Rp ' + (fee + petugas).toLocaleString('id-ID');
            }
        }

        function previewFile(input, previewId) {
            var preview = document.getElementById(previewId);
            if (input.files && input.files[0]) {
                var file = input.files[0];
                var ext = file.name.split('.').pop().toLowerCase();
                var isPDF = ext === 'pdf';
                var isImage = ['jpg', 'jpeg', 'png'].includes(ext);
                if (isPDF || isImage) {
                    preview.classList.remove('hidden');
                    if (isImage) {
                        var reader = new FileReader();
                        reader.onload = function(e) {
                            preview.innerHTML =
                                `<img src="${e.target.result}" class="w-12 h-12 object-cover rounded-lg border border-gray-200"><span class="text-sm text-green-700 ml-2">${file.name}</span>`;
                        };
                        reader.readAsDataURL(file);
                    } else {
                        preview.innerHTML =
                            `<i class="fas fa-file-pdf text-3xl text-red-500"></i><span class="text-sm text-green-700 ml-2">${file.name}</span>`;
                    }
                } else {
                    preview.classList.add('hidden');
                    alert('Format file tidak didukung. Gunakan PDF, JPG, atau PNG.');
                    input.value = '';
                }
            }
        }

        // ==========================================
        // FLOW: Produk -> Bulan -> Periode Harga -> Kota -> Harga
        // ==========================================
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
            var kotaSelect = document.getElementById('kota_asal');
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

            var url = "{{ route('transaksional.jamaah.flow.bulan') }}?produk_paket=" + encodeURIComponent(
                flowSelectedProduk);
            fetch(url).then(r => r.json()).then(json => {
                if (loadingBulan) loadingBulan.classList.add('hidden');
                var list = json.data || [];
                if (bulanSelect) {
                    bulanSelect.innerHTML = '<option value="">-- Pilih Bulan --</option>';
                    list.forEach(b => {
                        var opt = document.createElement('option');
                        opt.value = b.id;
                        opt.textContent = b.label;
                        opt.dataset.label = b.label;
                        opt.dataset.bulan = b.bulan;
                        opt.dataset.tahun = b.tahun;
                        bulanSelect.appendChild(opt);
                    });
                }
                if (list.length === 0 && emptyBulan) emptyBulan.classList.remove('hidden');
            }).catch(err => {
                console.error(err);
                if (loadingBulan) loadingBulan.classList.add('hidden');
            });
        }

        function onFlowBulanChange() {
            var bulanSelect = document.getElementById('bulan_keberangkatan_key');
            var opt = bulanSelect ? bulanSelect.options[bulanSelect.selectedIndex] : null;
            flowSelectedKeberangkatanId = bulanSelect ? bulanSelect.value : '';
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
            var kotaSelect = document.getElementById('kota_asal');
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

            var url = "{{ route('transaksional.jamaah.flow.periode-harga') }}?keberangkatan_id=" + encodeURIComponent(
                flowSelectedKeberangkatanId);
            fetch(url).then(r => r.json()).then(json => {
                if (loadingPeriode) loadingPeriode.classList.add('hidden');
                var list = json.data || [];
                if (periodeSelect) {
                    periodeSelect.innerHTML = '<option value="">-- Pilih Periode Harga --</option>';
                    list.forEach(p => {
                        var opt = document.createElement('option');
                        opt.value = p.bulan + '-' + p.tahun;
                        opt.textContent = p.label;
                        opt.dataset.bulan = p.bulan;
                        opt.dataset.tahun = p.tahun;
                        opt.dataset.label = p.label;
                        periodeSelect.appendChild(opt);
                    });
                }
                if (list.length === 0 && emptyPeriode) emptyPeriode.classList.remove('hidden');
            }).catch(err => {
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
            var kotaSelect = document.getElementById('kota_asal');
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
            fetch("{{ route('transaksional.jamaah.flow.kota') }}?" + params.toString())
                .then(r => r.json()).then(json => {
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
                }).catch(err => {
                    console.error(err);
                    if (loadingKota) loadingKota.classList.add('hidden');
                });
        }

        function onFlowKotaChange() {
            var sel = document.getElementById('kota_asal');
            var opt = sel ? sel.options[sel.selectedIndex] : null;
            flowSelectedKotaId = sel ? sel.value : '';
            flowSelectedKotaNama = opt ? (opt.dataset.nama || opt.textContent) : '';
            flowSelectedPulau = opt ? (opt.dataset.pulau || '') : '';
            flowSelectedBandara = opt ? (opt.dataset.bandara || '') : '';
            flowHargaData = null;

            var pulauInput = document.getElementById('pulau');
            var bandaraInput = document.getElementById('bandara_keberangkatan');
            if (pulauInput) pulauInput.value = flowSelectedPulau;
            if (bandaraInput) bandaraInput.value = flowSelectedBandara;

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
            fetch("{{ route('transaksional.jamaah.flow.harga') }}?" + params.toString())
                .then(r => r.json()).then(json => {
                    flowHargaData = json;
                    if (!json || !json.success) {
                        if (hargaContent) hargaContent.innerHTML = '<p class="text-sm text-red-600">' + (json && json
                            .error ? json.error : 'Harga tidak tersedia.') + '</p>';
                        return;
                    }
                    renderFlowHarga(json);
                }).catch(err => {
                    console.error(err);
                    if (hargaContent) hargaContent.innerHTML =
                    '<p class="text-sm text-red-600">Gagal memuat harga.</p>';
                });
        }

        function renderFlowHarga(data) {
            var hargaContent = document.getElementById('hargaContent');
            if (!hargaContent) return;
            var hb = data.harga_bulanan || {};
            var kuotaHtml = hb.is_unlimited ? '<div class="text-xs text-green-600">Kuota unlimited</div>' :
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
                '<div class="flex justify-between border-t pt-2"><span class="text-gray-600">Harga</span><span class="font-bold text-yellow-600 text-lg">' +
                (hb.harga_formatted || 'Rp 0') + '</span></div>' +
                kuotaHtml + fullHtml + '</div>' +
                '<input type="hidden" name="produk_paket" value="' + flowSelectedProduk + '">' +
                '<input type="hidden" name="kota_asal" value="' + flowSelectedKotaNama + '">' +
                '<input type="hidden" name="pulau" value="' + flowSelectedPulau + '">' +
                '<input type="hidden" name="bandara_keberangkatan" value="' + flowSelectedBandara + '">' +
                '<input type="hidden" name="bulan_keberangkatan" value="' + (data.keberangkatan ? data.keberangkatan.bulan :
                    '') + '">' +
                '<input type="hidden" name="tahun_keberangkatan" value="' + (data.keberangkatan ? data.keberangkatan.tahun :
                    '') + '">' +
                '<input type="hidden" name="keberangkatan_data[0][id_produk_keberangkatan]" value="' + (data.keberangkatan ?
                    data.keberangkatan.id : '') + '">' +
                '<input type="hidden" name="keberangkatan_data[0][id_produk_harga_bulanan]" value="' + (hb.id || '') +
                '">' +
                '<input type="hidden" name="keberangkatan_data[0][harga]" value="' + (hb.harga || 0) + '">' +
                '<input type="hidden" name="keberangkatan_data[0][bulan_harga]" value="' + (hb.bulan || '') + '">' +
                '<input type="hidden" name="keberangkatan_data[0][tahun_harga]" value="' + (hb.tahun || '') + '">';

            var idKeb = document.getElementById('id_keberangkatan');
            if (idKeb && data.produk) {
                var d = new Date();
                var y = d.getFullYear();
                var m = String(d.getMonth() + 1).padStart(2, '0');
                var rand = String(Math.floor(Math.random() * 1000)).padStart(3, '0');
                idKeb.value = 'PRD' + data.produk.id_produk + '-' + y + m + '-' + rand;
            }
        }

        // ==============================
        // UPGRADE HOTEL
        // ==============================
        function toggleUpgradeHotel() {
            document.getElementById('upgradeHotelContainer').classList.toggle('hidden');
        }

        function toggleHotelDetail(hotelId) {
            const checkbox = document.querySelector(`.upgrade-hotel-checkbox[data-hotel-id="${hotelId}"]`);
            const container = document.getElementById(`hotelDetailContainer-${hotelId}`);
            if (!checkbox || !container) return;
            if (checkbox.checked) {
                container.classList.remove('hidden');
                loadKamarsUpgrade(hotelId, container);
            } else {
                container.classList.add('hidden');
                container.innerHTML = '';
                removeUpgradeHiddenInputs(hotelId);
                updateTotalUpgradeHotel();
            }
        }

        function updateTotalUpgradeHotel() {
            const container = document.getElementById('upgradeHotelContainer');
            if (!container) return;
            let total = 0;
            container.querySelectorAll('.hotel-upgrade-item').forEach(h => {
                if (!h.querySelector('.upgrade-hotel-checkbox')?.checked) return;
                let subtotal = 0;
                h.querySelectorAll('.kamar-item').forEach(item => subtotal += hitungSubtotalPax(item));
                const hotelId = h.dataset.hotelId;
                const subEl = container.querySelector(`.subtotal-hotel-${hotelId}`);
                if (subEl) subEl.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
                total += subtotal;
            });
            const totalEl = document.getElementById('totalUpgradeHotel');
            if (totalEl) totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        function loadKamarsUpgrade(hotelId, container) {
            container.innerHTML =
                '<div class="text-xs text-gray-400 text-center py-2"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat tipe kamar...</div>';
            fetch(`{{ url('/transaksional/jamaah/get-kamars-by-hotel') }}/${hotelId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.count === 0) {
                        container.innerHTML =
                            '<div class="text-xs text-gray-400 text-center py-2">Tidak ada data kamar.</div>';
                        return;
                    }
                    container.innerHTML = '<div class="grid grid-cols-1 gap-2">' + data.html + '</div>' +
                        `<div class="mt-1 flex items-center justify-between bg-orange-50 rounded px-2 py-1"><span class="text-[10px] font-medium text-gray-600">Subtotal:</span><span class="text-xs font-bold text-orange-600 subtotal-hotel-${hotelId}">Rp 0</span></div>`;
                    container.querySelectorAll('.kamar-checkbox').forEach(cb => {
                        cb.addEventListener('change', () => {
                            const parent = cb.closest('.kamar-item');
                            parent.querySelectorAll('input:not(.kamar-checkbox)').forEach(input => {
                                input.disabled = !cb.checked;
                                input.classList.toggle('opacity-50', !cb.checked);
                                input.classList.toggle('bg-gray-50', !cb.checked);
                            });
                            updateUpgradeHiddenInputs(hotelId, container);
                            updateTotalUpgradeHotel();
                        });
                    });
                    container.querySelectorAll('.kamar-harga-pax').forEach(input => {
                        input.addEventListener('change', () => {
                            updateUpgradeHiddenInputs(hotelId, container);
                            updateTotalUpgradeHotel();
                        });
                        input.addEventListener('keyup', () => {
                            updateUpgradeHiddenInputs(hotelId, container);
                            updateTotalUpgradeHotel();
                        });
                    });
                })
                .catch(err => {
                    console.error(err);
                    container.innerHTML =
                    '<div class="text-xs text-red-500 text-center py-2">Gagal memuat kamar.</div>';
                });
        }

        function updateUpgradeHiddenInputs(hotelId, container) {
            removeUpgradeHiddenInputs(hotelId);
            const form = document.getElementById('jamaahForm');
            if (!form) return;
            container.querySelectorAll('.kamar-item').forEach(item => {
                const cb = item.querySelector('.kamar-checkbox');
                if (!cb || !cb.checked) return;
                const hargaPerPax = parseInt((item.querySelector('.kamar-harga-pax').value || '').replace(/^Rp\s*/,
                    '').replace(/\./g, '')) || 0;
                const jumlahPax = parseInt(item.querySelector('.kamar-jumlah-pax').value) || 1;
                const uniqueKey = `upgrade_hotels[${hotelId}_${cb.value}]`;
                const grp = document.createElement('div');
                grp.className = 'upgrade-hidden-group';
                grp.dataset.hotelId = hotelId;
                grp.innerHTML = `
                    <input type="hidden" name="${uniqueKey}[id_hotel]" value="${hotelId}">
                    <input type="hidden" name="${uniqueKey}[id_kamar]" value="${cb.value}">
                    <input type="hidden" name="${uniqueKey}[tipe_kamar]" value="${cb.dataset.tipe}">
                    <input type="hidden" name="${uniqueKey}[jumlah_pax]" value="${jumlahPax}">
                    <input type="hidden" name="${uniqueKey}[harga_per_pax]" value="${hargaPerPax}">
                `;
                form.appendChild(grp);
            });
        }

        function removeUpgradeHiddenInputs(hotelId) {
            const form = document.getElementById('jamaahForm');
            if (!form) return;
            form.querySelectorAll(`.upgrade-hidden-group[data-hotel-id="${hotelId}"]`).forEach(el => el.remove());
        }

        document.addEventListener('DOMContentLoaded', function() {
            loadFlowProduk();

            var produkEl = document.getElementById('produk_paket');
            if (produkEl) produkEl.addEventListener('change', onFlowProdukChange);
            var bulanEl = document.getElementById('bulan_keberangkatan_key');
            if (bulanEl) bulanEl.addEventListener('change', onFlowBulanChange);
            var periodeEl = document.getElementById('periode_harga_key');
            if (periodeEl) periodeEl.addEventListener('change', onFlowPeriodeChange);
            var kotaEl = document.getElementById('kota_asal');
            if (kotaEl) kotaEl.addEventListener('change', onFlowKotaChange);

            togglePembuatanPassport();
            updateTotalPendampingan();

            var form = document.getElementById('jamaahForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (!validateInformasiPribadi()) {
                        e.preventDefault();
                        return false;
                    }
                    if (!validateFlowProduk()) {
                        e.preventDefault();
                        return false;
                    }
                    ['fee_agent', 'pendampingan_fee', 'pendampingan_fee_petugas'].forEach(function(id) {
                        var input = document.getElementById(id);
                        if (input) {
                            var raw = input.value.replace(/\./g, '');
                            input.value = raw === '' ? '0' : raw;
                        }
                    });
                });
            }
        });
    </script>
@endpush
