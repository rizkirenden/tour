@extends('layouts.app')

@section('title', 'Pembayaran Keluarga / Kelompok - Arrum Tour')
@section('page-title', 'Pembayaran Keluarga / Kelompok')

@section('breadcrumb')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <a href="{{ route('transaksional.keluarga.show', $keluarga->id_keluarga) }}"
            class="text-gray-500 hover:text-yellow-600">Keluarga / Kelompok</a>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <span class="text-gray-500 font-medium">Pembayaran</span>
    </li>
@endsection

@section('content')
    <div class="mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h5 class="text-sm font-semibold text-gray-700">Form Pembayaran Keluarga / Kelompok</h5>
                    <p class="text-xs text-gray-400 mt-0.5">Lakukan pembayaran untuk seluruh keluarga / kelompok</p>
                </div>
                <a href="{{ route('transaksional.keluarga.show', $keluarga->id_keluarga) }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm font-medium">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali
                </a>
            </div>

            <div class="p-6">
                <!-- Header -->
                <div
                    class="bg-gradient-to-r from-yellow-50 to-yellow-100/50 rounded-xl p-6 mb-6 border border-yellow-200/50">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800">
                                {{ $keluarga->nama_kepala_keluarga ?? $keluarga->nama_keluarga }}</h2>
                            <div class="flex items-center gap-2 flex-wrap mt-1">
                                <span class="px-3 py-1 bg-blue-500 text-white text-xs font-medium rounded-full">
                                    {{ $keluarga->kode_keluarga }}
                                </span>
                                {!! $keluarga->status_pembayaran_badge !!}
                                {!! $keluarga->kelebihan_bayar_badge !!}
                            </div>
                            <p class="text-gray-500 text-sm mt-1">
                                <i class="fas fa-users mr-1"></i> Jamaah: {{ $keluarga->jamaahs->count() }} Orang
                            </p>
                            <p class="text-gray-500 text-sm mt-1">
                                <i class="fas fa-tag text-rose-500 mr-1"></i>
                                Total Diskon: {{ $keluarga->total_diskon_formatted }}
                                @if ($keluarga->jamaahs->count() > 0)
                                    <span class="text-xs">(≈ {{ $keluarga->diskon_per_orang_formatted }}/orang)</span>
                                @endif
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-bold text-yellow-600">
                                {{ $keluarga->total_tagihan_setelah_diskon_formatted }}</p>
                            <p class="text-sm text-gray-500">Total Tagihan</p>
                        </div>
                    </div>
                </div>

                <!-- Detail Keuangan -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="bg-green-50 rounded-xl p-4 border border-green-200 text-center">
                        <p class="text-xs text-gray-500">Total Dibayar</p>
                        <p class="text-xl font-bold text-green-600">{{ $keluarga->total_dibayar_formatted }}</p>
                        @if ($keluarga->total_refund > 0)
                            <p class="text-[10px] text-gray-400 mt-1">
                                Net: {{ $keluarga->net_dibayar_formatted }}
                            </p>
                        @endif
                    </div>
                    <div class="bg-red-50 rounded-xl p-4 border border-red-200 text-center">
                        <p class="text-xs text-gray-500">Sisa Tagihan</p>
                        <p class="text-xl font-bold text-red-600">{{ $keluarga->sisa_tagihan_formatted }}</p>
                    </div>
                    <div class="bg-blue-50 rounded-xl p-4 border border-blue-200 text-center">
                        <p class="text-xs text-gray-500">Status</p>
                        <p class="text-xl font-bold text-blue-600">{!! $keluarga->status_pembayaran_badge !!}</p>
                    </div>
                </div>

                {{-- ALERT KELEBIHAN BAYAR + TOMBOL REFUND --}}
                @if ($keluarga->sisa_kelebihan_bayar > 0)
                    <div class="bg-amber-50 border-2 border-amber-400 rounded-xl p-4 mb-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex-1 min-w-[250px]">
                                <p class="text-sm font-bold text-amber-800 flex items-center gap-2">
                                    <i class="fas fa-hand-holding-usd text-lg"></i>
                                    ADA KELEBIHAN BAYAR
                                </p>
                                <p class="text-xs text-amber-700 mt-1">
                                    Keluarga sudah membayar melebihi tagihan. Silakan proses pengembalian dana (refund).
                                </p>
                                <div class="mt-2 grid grid-cols-2 md:grid-cols-3 gap-2 text-xs">
                                    <div class="bg-white rounded p-2 border border-amber-200">
                                        <span class="text-gray-500">Total Dibayar:</span>
                                        <span
                                            class="font-bold text-gray-700">{{ $keluarga->total_dibayar_formatted }}</span>
                                    </div>
                                    <div class="bg-white rounded p-2 border border-amber-200">
                                        <span class="text-gray-500">Total Tagihan:</span>
                                        <span
                                            class="font-bold text-gray-700">{{ $keluarga->total_tagihan_setelah_diskon_formatted }}</span>
                                    </div>
                                    <div class="bg-white rounded p-2 border border-amber-300">
                                        <span class="text-gray-500">Sisa Kelebihan:</span>
                                        <span
                                            class="font-bold text-amber-700">{{ $keluarga->sisa_kelebihan_bayar_formatted }}</span>
                                    </div>
                                </div>
                                @if ($keluarga->total_refund > 0)
                                    <p class="text-xs text-gray-500 mt-1">
                                        Sudah di-refund: <strong>{{ $keluarga->total_refund_formatted }}</strong>
                                    </p>
                                @endif
                            </div>
                            <button type="button" onclick="openRefundModal()"
                                class="inline-flex items-center px-4 py-2 bg-amber-500 text-white rounded-lg hover:bg-amber-600 transition text-sm font-medium whitespace-nowrap">
                                <i class="fas fa-undo-alt mr-2"></i> Proses Refund
                            </button>
                        </div>
                    </div>

                    {{-- MODAL REFUND --}}
                    <div id="refundModal"
                        class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
                        <div class="bg-white rounded-2xl max-w-md w-full max-h-[90vh] overflow-y-auto">
                            <div
                                class="sticky top-0 bg-white px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                                <h5 class="text-lg font-semibold text-gray-800 flex items-center">
                                    <i class="fas fa-hand-holding-usd text-amber-500 mr-2"></i> Proses Refund Keluarga
                                </h5>
                                <button type="button" onclick="closeRefundModal()"
                                    class="text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                            </div>
                            <form action="{{ route('transaksional.keluarga.proses-refund', $keluarga->id_keluarga) }}"
                                method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                                @csrf

                                <div class="bg-amber-50 rounded-lg p-3 border border-amber-200">
                                    <p class="text-xs text-amber-700">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        Sisa kelebihan yang bisa di-refund:
                                        <strong
                                            class="text-amber-800">{{ $keluarga->sisa_kelebihan_bayar_formatted }}</strong>
                                    </p>
                                </div>

                                {{-- ✅ BARU: Pilih Jamaah Penerima Refund --}}
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                        Jamaah Penerima Refund <span class="text-red-500">*</span>
                                    </label>
                                    <select name="id_jamaah" required
                                        class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-sm">
                                        <option value="">-- Pilih Jamaah --</option>
                                        @foreach ($keluarga->jamaahs as $j)
                                            <option value="{{ $j->id_jamaah }}"
                                                {{ old('id_jamaah') == $j->id_jamaah ? 'selected' : '' }}>
                                                {{ $j->nama_lengkap }}
                                                @if ($j->is_kepala_keluarga)
                                                    (Kepala Keluarga)
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_jamaah')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                        Metode Pengembalian <span class="text-red-500">*</span>
                                    </label>
                                    <select name="id_metode_pembayaran" required
                                        class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-sm">
                                        <option value="">-- Pilih Metode --</option>
                                        @foreach ($metodePembayarans as $m)
                                            <option value="{{ $m->id_metode }}"
                                                {{ old('id_metode_pembayaran') == $m->id_metode ? 'selected' : '' }}>
                                                {{ $m->kode_bank ?? ($m->e_wallet_type ?? $m->jenis_pembayaran) }}
                                                - {{ $m->nama_bank ?? $m->jenis_pembayaran }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_metode_pembayaran')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                        Tanggal Refund <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" name="tanggal_transaksi"
                                        value="{{ old('tanggal_transaksi', date('Y-m-d')) }}" required
                                        class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-sm">
                                    @error('tanggal_transaksi')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                        Jumlah Refund <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <span
                                            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Rp</span>
                                        <input type="text" name="jumlah_refund" id="jumlah_refund_keluarga"
                                            value="{{ old('jumlah_refund', number_format($keluarga->sisa_kelebihan_bayar, 0, ',', '.')) }}"
                                            required oninput="formatRupiahRefundKeluarga(this)"
                                            class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-lg">
                                    </div>
                                    <p class="text-xs text-gray-400 mt-1">
                                        Maksimal: {{ $keluarga->sisa_kelebihan_bayar_formatted }}
                                    </p>
                                    @error('jumlah_refund')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                        Bukti Refund <span class="text-xs text-gray-400">(opsional)</span>
                                    </label>
                                    <input type="file" name="bukti_pembayaran" accept=".pdf,.jpg,.jpeg,.png"
                                        class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-medium file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100">
                                    @error('bukti_pembayaran')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Keterangan</label>
                                    <textarea name="keterangan" rows="2"
                                        class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-sm"
                                        placeholder="Contoh: Pengembalian kelebihan bayar keluarga">{{ old('keterangan') }}</textarea>
                                </div>

                                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                                    <button type="button" onclick="closeRefundModal()"
                                        class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">Batal</button>
                                    <button type="submit"
                                        class="px-4 py-2 bg-amber-500 text-white rounded-lg hover:bg-amber-600 transition">
                                        <i class="fas fa-check-circle mr-2"></i> Proses Refund
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif

                <!-- Info Pembayaran -->
                <div class="bg-blue-50 rounded-xl p-4 border border-blue-200 mb-6">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-500 mt-0.5 mr-3"></i>
                        <div>
                            <p class="text-sm text-blue-700 font-medium">Informasi Pembayaran Keluarga / Kelompok</p>
                            <p class="text-xs text-blue-600 mt-1">
                                Pembayaran akan dibagi secara proporsional ke seluruh jamaah berdasarkan tagihan
                                masing-masing.
                            </p>
                            <p class="text-xs text-blue-600 mt-1">
                                <i class="fas fa-check-circle mr-1"></i>
                                Total tagihan = Harga Produk + Pembuatan Passport − Diskon.
                                Fee Agent <span class="text-red-500 font-medium">TIDAK</span> termasuk.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Rincian Tagihan per Jamaah -->
                <div class="bg-gray-50 rounded-xl p-5 border border-gray-100 mb-6">
                    <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center justify-between flex-wrap gap-2">
                        <span>
                            <i class="fas fa-users text-yellow-500 mr-2"></i> Rincian Tagihan per Jamaah
                        </span>
                        @if ($keluarga->jamaahs->sum('sisa_kelebihan_bayar') > 0)
                            <span class="text-xs bg-amber-100 text-amber-800 px-2 py-1 rounded-full">
                                <i class="fas fa-info-circle mr-1"></i>
                                {{ $keluarga->jamaahs->filter(fn($j) => $j->sisa_kelebihan_bayar > 0)->count() }}
                                jamaah punya kelebihan bayar
                            </span>
                        @endif
                    </h6>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b-2 border-gray-300 bg-gray-100">
                                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">#</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase">Nama</th>
                                    <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Status
                                        Kawin</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Harga
                                        Produk</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Passport
                                    </th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Kotor
                                    </th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Diskon
                                    </th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Tagihan
                                    </th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Dibayar
                                    </th>
                                    <th
                                        class="px-3 py-2 text-right text-xs font-semibold text-amber-700 uppercase bg-amber-50">
                                        Refund</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold text-gray-600 uppercase">Net
                                        Dibayar</th>
                                    <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase">Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($keluarga->jamaahs as $jamaah)
                                    @php
                                        $jamaahTotalRefund = (int) ($jamaah->total_refund ?? 0);
                                        $jamaahNetDibayar = max(0, (int) $jamaah->total_dibayar - $jamaahTotalRefund);
                                        $jamaahSisaKelebihan = (int) ($jamaah->sisa_kelebihan_bayar ?? 0);
                                        $rowClass = $jamaahSisaKelebihan > 0 ? 'bg-amber-50/40' : '';
                                    @endphp
                                    <tr class="hover:bg-white transition-colors {{ $rowClass }}">
                                        <td class="px-3 py-2 text-gray-600">{{ $loop->iteration }}</td>
                                        <td class="px-3 py-2">
                                            <div class="font-medium text-gray-800">{{ $jamaah->nama_lengkap }}</div>
                                            @if ($jamaahSisaKelebihan > 0)
                                                <p class="text-[10px] text-amber-700 mt-0.5">
                                                    <i class="fas fa-hand-holding-usd mr-1"></i>
                                                    Kelebihan belum di-refund:
                                                    <strong>Rp
                                                        {{ number_format($jamaahSisaKelebihan, 0, ',', '.') }}</strong>
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            {!! $jamaah->status_kawin_badge !!}
                                        </td>
                                        <td class="px-3 py-2 text-right text-gray-600">
                                            {{ $jamaah->harga_produk_formatted }}
                                        </td>
                                        <td class="px-3 py-2 text-right text-purple-600">
                                            {{ $jamaah->total_pembuatan_passport_formatted }}
                                        </td>
                                        <td class="px-3 py-2 text-right font-medium text-gray-800">
                                            {{ $jamaah->total_tagihan_sebelum_diskon_formatted }}
                                        </td>
                                        <td class="px-3 py-2 text-right text-red-600">
                                            {{ $jamaah->total_diskon_formatted }}
                                        </td>
                                        <td class="px-3 py-2 text-right font-bold text-gray-900">
                                            {{ $jamaah->total_tagihan_setelah_diskon_formatted }}
                                        </td>
                                        <td class="px-3 py-2 text-right text-green-600 font-medium">
                                            {{ $jamaah->total_dibayar_formatted }}
                                        </td>
                                        <td
                                            class="px-3 py-2 text-right font-medium {{ $jamaahTotalRefund > 0 ? 'text-amber-700 bg-amber-50' : 'text-gray-400' }}">
                                            @if ($jamaahTotalRefund > 0)
                                                <span class="inline-flex items-center gap-1">
                                                    <i class="fas fa-undo-alt text-[10px]"></i>
                                                    −Rp {{ number_format($jamaahTotalRefund, 0, ',', '.') }}
                                                </span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td
                                            class="px-3 py-2 text-right font-bold {{ $jamaahTotalRefund > 0 ? 'text-gray-900' : 'text-gray-700' }}">
                                            Rp {{ number_format($jamaahNetDibayar, 0, ',', '.') }}
                                        </td>
                                        <td class="px-3 py-2 text-center">{!! $jamaah->status_pembayaran_badge !!}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-gray-300 bg-gray-100">
                                <tr class="font-bold">
                                    <td colspan="5" class="px-3 py-2 text-right">TOTAL</td>
                                    <td class="px-3 py-2 text-right text-gray-800">
                                        {{ $keluarga->total_tagihan_sebelum_diskon_formatted }}
                                    </td>
                                    <td class="px-3 py-2 text-right text-red-600">
                                        -{{ $keluarga->total_diskon_formatted }}
                                    </td>
                                    <td class="px-3 py-2 text-right text-yellow-700">
                                        {{ $keluarga->total_tagihan_setelah_diskon_formatted }}
                                    </td>
                                    <td class="px-3 py-2 text-right text-green-700">
                                        {{ $keluarga->total_dibayar_formatted }}
                                    </td>
                                    <td class="px-3 py-2 text-right text-amber-700 bg-amber-50">
                                        @if ($keluarga->total_refund > 0)
                                            <span class="inline-flex items-center gap-1">
                                                <i class="fas fa-undo-alt text-[10px]"></i>
                                                −{{ $keluarga->total_refund_formatted }}
                                            </span>
                                        @else
                                            Rp 0
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right text-gray-900">
                                        {{ $keluarga->net_dibayar_formatted }}
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if ($keluarga->total_refund > 0 || $keluarga->sisa_kelebihan_bayar > 0)
                        <div class="mt-3 pt-3 border-t border-gray-200 grid grid-cols-1 md:grid-cols-3 gap-2 text-xs">
                            <div class="bg-white rounded p-2 border border-green-200">
                                <span class="text-gray-500">Total Dibayar:</span>
                                <strong class="text-green-700">{{ $keluarga->total_dibayar_formatted }}</strong>
                            </div>
                            <div class="bg-white rounded p-2 border border-amber-200">
                                <span class="text-gray-500">Sudah Di-refund:</span>
                                <strong class="text-amber-700">−{{ $keluarga->total_refund_formatted }}</strong>
                            </div>
                            <div class="bg-white rounded p-2 border border-gray-300">
                                <span class="text-gray-500">Net Diterima:</span>
                                <strong class="text-gray-900">{{ $keluarga->net_dibayar_formatted }}</strong>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- UPGRADE HOTEL KELUARGA --}}
                @if (
                    $keluarga->upgradeHotels->count() > 0 ||
                        $keluarga->jamaahs->sum(fn($j) => $j->upgradeHotels->sum('total_harga')) > 0)
                    <div class="bg-orange-50 rounded-xl p-5 border border-orange-200 mb-6">
                        <h6 class="text-sm font-semibold text-gray-700 mb-4 flex items-center justify-between">
                            <span>
                                <i class="fas fa-hotel text-orange-500 mr-2"></i> Upgrade Hotel & Kamar
                            </span>
                            <span class="text-xs bg-orange-100 text-orange-800 px-2 py-0.5 rounded-full">
                                Total Keluarga: {{ $keluarga->total_upgrade_hotel_formatted }}
                            </span>
                        </h6>

                        <div class="bg-blue-50 rounded-lg p-3 border border-blue-200 mb-4">
                            <p class="text-xs text-blue-700">
                                <i class="fas fa-info-circle mr-1"></i>
                                Upgrade hotel <strong>sudah termasuk</strong> dalam total tagihan.
                                Upgrade keluarga dibagi rata, upgrade personal dibebankan ke jamaah masing-masing.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">
                            <div class="bg-white rounded-lg p-3 border border-orange-200 text-center">
                                <p class="text-xs text-gray-500">Upgrade Keluarga</p>
                                <p class="text-sm font-bold text-orange-600">
                                    {{ $keluarga->total_upgrade_hotel_formatted }}</p>
                            </div>
                            <div class="bg-white rounded-lg p-3 border border-blue-200 text-center">
                                <p class="text-xs text-gray-500">Jamaah</p>
                                <p class="text-sm font-bold text-blue-600">{{ $keluarga->jamaahs->count() }} Orang</p>
                            </div>
                            <div class="bg-white rounded-lg p-3 border border-purple-200 text-center">
                                <p class="text-xs text-gray-500">Per Jamaah</p>
                                <p class="text-sm font-bold text-purple-600">
                                    {{ $keluarga->upgrade_hotel_per_jamaah_formatted }}</p>
                            </div>
                        </div>

                        @if ($keluarga->upgradeHotels->count() > 0)
                            <div class="overflow-x-auto mb-3">
                                <table class="w-full text-sm bg-white rounded-lg overflow-hidden">
                                    <thead class="bg-gray-100">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase">
                                                Hotel</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase">
                                                Tipe Kamar</th>
                                            <th class="px-3 py-2 text-right text-xs font-semibold text-gray-500 uppercase">
                                                Jumlah Pax</th>
                                            <th class="px-3 py-2 text-right text-xs font-semibold text-gray-500 uppercase">
                                                Harga/Pax</th>
                                            <th class="px-3 py-2 text-right text-xs font-semibold text-gray-500 uppercase">
                                                Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach ($keluarga->upgradeHotels as $upgrade)
                                            <tr>
                                                <td class="px-3 py-2">
                                                    <span
                                                        class="font-medium text-gray-700">{{ $upgrade->hotel->nama_hotel ?? '-' }}</span>
                                                    <p class="text-xs text-gray-400">{{ $upgrade->hotel->kota ?? '' }}</p>
                                                </td>
                                                <td class="px-3 py-2 text-gray-600">{{ $upgrade->tipe_kamar ?? '-' }}</td>
                                                <td class="px-3 py-2 text-right text-gray-600">{{ $upgrade->jumlah_pax }}
                                                    orang</td>
                                                <td class="px-3 py-2 text-right text-gray-600">
                                                    {{ $upgrade->harga_per_pax_formatted }}</td>
                                                <td class="px-3 py-2 text-right font-bold text-orange-600">
                                                    {{ $upgrade->total_harga_formatted }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="bg-orange-100 border-t-2 border-orange-300">
                                        <tr>
                                            <td colspan="4" class="px-3 py-2 text-right font-bold text-gray-700">TOTAL
                                            </td>
                                            <td class="px-3 py-2 text-right font-bold text-orange-700">
                                                {{ $keluarga->total_upgrade_hotel_formatted }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @endif

                        @php
                            $jamaahWithUpgrade = $keluarga->jamaahs->filter(fn($j) => $j->upgradeHotels->count() > 0);
                        @endphp

                        @if ($jamaahWithUpgrade->count() > 0)
                            <div class="mt-3 pt-3 border-t border-orange-200">
                                <h6 class="text-xs font-semibold text-gray-600 mb-2">
                                    <i class="fas fa-user mr-1 text-blue-500"></i> Upgrade Personal per Jamaah
                                </h6>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                    @foreach ($jamaahWithUpgrade as $jamaah)
                                        <div
                                            class="bg-white rounded-lg p-2 border border-blue-200 flex justify-between items-center">
                                            <div>
                                                <span
                                                    class="font-medium text-gray-700 text-sm">{{ $jamaah->nama_lengkap }}</span>
                                                <p class="text-xs text-gray-400">{{ $jamaah->upgradeHotels->count() }}
                                                    item upgrade</p>
                                            </div>
                                            <span
                                                class="text-sm font-bold text-blue-600">{{ $jamaah->total_upgrade_hotel_formatted }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Form Pembayaran -->
                <form action="{{ route('transaksional.keluarga.bayar.store', $keluarga->id_keluarga) }}" method="POST"
                    enctype="multipart/form-data" id="formPembayaranKeluarga">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Metode Pembayaran <span class="text-red-500">*</span>
                            </label>
                            <select name="id_metode_pembayaran"
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500"
                                required>
                                <option value="">-- Pilih Metode --</option>

                                @php
                                    $bankTransfers = $metodePembayarans->where('jenis_pembayaran', 'bank_transfer');
                                    $cashs = $metodePembayarans->where('jenis_pembayaran', 'cash');
                                    $eWallets = $metodePembayarans->where('jenis_pembayaran', 'e_wallet');
                                @endphp

                                @if ($bankTransfers->count() > 0)
                                    <optgroup label="🏦 Bank Transfer">
                                        @foreach ($bankTransfers as $metode)
                                            <option value="{{ $metode->id_metode }}"
                                                {{ old('id_metode_pembayaran') == $metode->id_metode ? 'selected' : '' }}>
                                                {{ $metode->kode_bank }} - {{ $metode->nama_bank }}
                                                ({{ $metode->nomor_rekening }})
                                                @if ($metode->atas_nama)
                                                    - a/n {{ $metode->atas_nama }}
                                                @endif
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif

                                @if ($cashs->count() > 0)
                                    <optgroup label="💰 Cash / Tunai">
                                        @foreach ($cashs as $metode)
                                            <option value="{{ $metode->id_metode }}"
                                                {{ old('id_metode_pembayaran') == $metode->id_metode ? 'selected' : '' }}>
                                                Cash / Tunai
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif

                                @if ($eWallets->count() > 0)
                                    <optgroup label="📱 E-Wallet">
                                        @foreach ($eWallets as $metode)
                                            <option value="{{ $metode->id_metode }}"
                                                {{ old('id_metode_pembayaran') == $metode->id_metode ? 'selected' : '' }}>
                                                {{ $metode->e_wallet_type }} - {{ $metode->nomor_telepon }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                            @error('id_metode_pembayaran')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- ✅ Jenis Pembayaran -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Jenis Pembayaran <span class="text-red-500">*</span>
                            </label>
                            <select name="id_jenis_pembayaran" id="id_jenis_pembayaran"
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500"
                                required>
                                <option value="">-- Pilih Jenis Pembayaran --</option>
                                @foreach ($jenisPembayarans as $jenis)
                                    @php $kodeJenis = $jenis->kode; @endphp
                                    <option value="{{ $jenis->id_jenis_pembayaran }}"
                                        {{ old('id_jenis_pembayaran') == $jenis->id_jenis_pembayaran ? 'selected' : '' }}
                                        data-kode="{{ $kodeJenis ?? '' }}">
                                        {{ $jenis->nama }}
                                        @if ($kodeJenis === 'DP')
                                            (Pembayaran Awal)
                                        @elseif ($kodeJenis === 'ANGSURAN')
                                            (Cicilan)
                                        @elseif ($kodeJenis === 'LUNAS')
                                            (Pelunasan)
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('id_jenis_pembayaran')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                            <p id="jenisInfo" class="text-xs text-gray-400 mt-2">
                                <i class="fas fa-info-circle mr-1"></i> Pilih jenis pembayaran yang sesuai
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Tanggal Transaksi <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="tanggal_transaksi"
                                value="{{ old('tanggal_transaksi', date('Y-m-d')) }}"
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500"
                                required>
                            @error('tanggal_transaksi')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Jumlah Bayar <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm">Rp</span>
                                <input type="text" name="jumlah_bayar" id="jumlah_bayar"
                                    value="{{ old('jumlah_bayar') ? number_format(old('jumlah_bayar'), 0, ',', '.') : '' }}"
                                    class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl text-lg focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500"
                                    placeholder="0" required oninput="formatRupiah(this)" autocomplete="off">
                            </div>
                            <div class="mt-2 flex gap-2 flex-wrap">
                                <button type="button" onclick="setJumlah(25)"
                                    class="px-3 py-1 bg-gray-100 text-gray-700 rounded-lg text-xs hover:bg-gray-200 transition">25%</button>
                                <button type="button" onclick="setJumlah(50)"
                                    class="px-3 py-1 bg-gray-100 text-gray-700 rounded-lg text-xs hover:bg-gray-200 transition">50%</button>
                                <button type="button" onclick="setJumlah(75)"
                                    class="px-3 py-1 bg-gray-100 text-gray-700 rounded-lg text-xs hover:bg-gray-200 transition">75%</button>
                                <button type="button" onclick="setJumlah(100)"
                                    class="px-3 py-1 bg-gray-100 text-gray-700 rounded-lg text-xs hover:bg-gray-200 transition">100%</button>
                                <button type="button" onclick="setJumlahSisa()"
                                    class="px-3 py-1 bg-yellow-100 text-yellow-700 rounded-lg text-xs hover:bg-yellow-200 transition">Sisa</button>
                            </div>
                            @error('jumlah_bayar')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Upload Bukti <span class="text-red-500">*</span>
                            </label>
                            <input type="file" name="bukti_pembayaran" id="bukti_pembayaran"
                                accept="image/*,application/pdf" required
                                class="w-full px-3 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-medium file:bg-yellow-50 file:text-yellow-700 hover:file:bg-yellow-100"
                                onchange="previewBukti(this)">
                            <p class="text-xs text-gray-400 mt-1">
                                <span class="text-red-500 font-medium">Wajib diisi.</span>
                                Format: JPG, PNG, PDF (Max 2MB)
                            </p>
                            <div id="previewBukti" class="mt-2 hidden">
                                <img id="previewImage" src="#" alt="Preview Bukti"
                                    class="w-20 h-20 object-cover rounded-lg border border-gray-200">
                                <p id="previewName" class="text-xs text-gray-500 mt-1"></p>
                            </div>
                            @error('bukti_pembayaran')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Keterangan</label>
                            <input type="text" name="keterangan" value="{{ old('keterangan') }}"
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500"
                                placeholder="Catatan (opsional)">
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-6 border-t mt-6">
                        <a href="{{ route('transaksional.keluarga.show', $keluarga->id_keluarga) }}"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition">Batal</a>
                        <button type="submit"
                            class="px-6 py-2 bg-yellow-500 text-white rounded-xl hover:bg-yellow-600 transition shadow-sm hover:shadow">
                            <i class="fas fa-check-circle mr-2"></i> Proses Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const sisaTagihan = {{ max(0, $keluarga->sisa_tagihan) }};
        const totalTagihan = {{ $keluarga->total_tagihan_setelah_diskon }};
        const maxRefundKeluarga = {{ (int) $keluarga->sisa_kelebihan_bayar }};

        function formatRupiah(input) {
            let value = input.value.replace(/[^\d]/g, '');
            if (value === '') {
                input.value = '';
                return;
            }
            let number = parseInt(value);
            if (isNaN(number)) {
                input.value = '';
                return;
            }
            input.value = number.toLocaleString('id-ID');
        }

        function formatRupiahRefundKeluarga(input) {
            let value = input.value.replace(/[^\d]/g, '');
            if (value === '') {
                input.value = '';
                return;
            }
            let number = parseInt(value);
            if (isNaN(number)) {
                input.value = '';
                return;
            }
            input.value = number.toLocaleString('id-ID');
        }

        function getRawValue(input) {
            return parseInt(input.value.replace(/[^\d]/g, '')) || 0;
        }

        function setJumlah(persen) {
            let jumlah = Math.round((totalTagihan * persen) / 100);
            if (persen === 100) jumlah = sisaTagihan;
            document.getElementById('jumlah_bayar').value = jumlah.toLocaleString('id-ID');
        }

        function setJumlahSisa() {
            document.getElementById('jumlah_bayar').value = sisaTagihan.toLocaleString('id-ID');
        }

        function previewBukti(input) {
            const preview = document.getElementById('previewBukti');
            const image = document.getElementById('previewImage');
            const name = document.getElementById('previewName');

            if (input.files && input.files[0]) {
                const file = input.files[0];
                const allowed = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
                if (!allowed.includes(file.type)) {
                    alert('Format file harus JPG, PNG, atau PDF!');
                    input.value = '';
                    preview.classList.add('hidden');
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file maksimal 2MB!');
                    input.value = '';
                    preview.classList.add('hidden');
                    return;
                }
                if (file.type === 'application/pdf') {
                    preview.classList.remove('hidden');
                    image.classList.add('hidden');
                    name.textContent = file.name + ' (PDF)';
                } else {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        preview.classList.remove('hidden');
                        image.classList.remove('hidden');
                        image.src = e.target.result;
                        name.textContent = file.name;
                    };
                    reader.readAsDataURL(file);
                }
            } else {
                preview.classList.add('hidden');
            }
        }

        // ✅ JENIS PEMBAYARAN INFO
        document.getElementById('id_jenis_pembayaran')?.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            const kode = opt.dataset.kode || '';
            const info = document.getElementById('jenisInfo');

            if (kode === 'DP') {
                info.innerHTML =
                    '<i class="fas fa-info-circle mr-1"></i> DP: Pembayaran awal (biasanya minimal 50% dari total tagihan)';
            } else if (kode === 'ANGSURAN') {
                info.innerHTML = '<i class="fas fa-info-circle mr-1"></i> Angsuran: Pembayaran cicilan';
            } else if (kode === 'LUNAS') {
                info.innerHTML = '<i class="fas fa-info-circle mr-1"></i> Lunas: Pembayaran 100% dari sisa tagihan';
            } else {
                info.innerHTML = '<i class="fas fa-info-circle mr-1"></i> Pilih jenis pembayaran yang sesuai';
            }
        });

        // MODAL REFUND
        function openRefundModal() {
            const modal = document.getElementById('refundModal');
            if (modal) modal.classList.remove('hidden');
        }

        function closeRefundModal() {
            const modal = document.getElementById('refundModal');
            if (modal) modal.classList.add('hidden');
        }

        // DOM LOADED
        document.addEventListener('DOMContentLoaded', function() {
            const oldJenis = '{{ old('id_jenis_pembayaran') }}';
            if (oldJenis) {
                const sel = document.getElementById('id_jenis_pembayaran');
                if (sel) {
                    sel.value = oldJenis;
                    sel.dispatchEvent(new Event('change'));
                }
            }
            const refundModal = document.getElementById('refundModal');
            if (refundModal) {
                refundModal.addEventListener('click', function(e) {
                    if (e.target === this) closeRefundModal();
                });
            }
        });

        // SUBMIT FORM
        document.getElementById('formPembayaranKeluarga').addEventListener('submit', function(e) {
            const buktiInput = document.getElementById('bukti_pembayaran');
            if (!buktiInput.files || buktiInput.files.length === 0) {
                e.preventDefault();
                alert('⚠️ Bukti pembayaran WAJIB diupload sebelum memproses pembayaran!');
                buktiInput.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                buktiInput.focus();
                return false;
            }
            const jumlahInput = document.getElementById('jumlah_bayar');
            jumlahInput.value = getRawValue(jumlahInput);
        });

        // VALIDASI REFUND
        const refundForm = document.querySelector('#refundModal form');
        if (refundForm) {
            refundForm.addEventListener('submit', function(e) {
                const jumlahInput = document.getElementById('jumlah_refund_keluarga');
                const rawValue = getRawValue(jumlahInput);

                if (rawValue <= 0) {
                    e.preventDefault();
                    alert('Jumlah refund harus lebih dari 0.');
                    return false;
                }
                if (rawValue > maxRefundKeluarga) {
                    e.preventDefault();
                    alert('Jumlah refund melebihi sisa kelebihan bayar (maks: Rp ' + maxRefundKeluarga
                        .toLocaleString('id-ID') + ').');
                    return false;
                }
                jumlahInput.value = rawValue;
            });
        }
    </script>
@endpush
