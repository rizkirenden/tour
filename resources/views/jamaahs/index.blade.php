@extends('layouts.app')

@section('title', 'Jamaah - Arrum Tour')
@section('page-title', 'Jamaah')

@section('breadcrumb')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <span class="text-gray-500">Transaksional</span>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <span class="text-gray-500 font-medium">Jamaah</span>
    </li>
@endsection

@section('content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h5 class="text-sm font-semibold text-gray-700">Daftar Jamaah</h5>
                <p class="text-xs text-gray-400 mt-0.5">Kelola semua data jamaah</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs text-gray-500">
                    Total: <span class="font-medium text-gray-700">{{ $data->total() }}</span> jamaah
                </span>
                <a href="{{ route('transaksional.jamaah.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition text-sm font-medium shadow-sm hover:shadow">
                    <i class="fas fa-plus mr-2"></i> Tambah Jamaah
                </a>
            </div>
        </div>

        <div class="p-6">
            {{-- Filter --}}
            <div class="mb-4">
                <form action="{{ route('transaksional.jamaah.index') }}" method="GET" id="filterForm">
                    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        {{-- Search --}}
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}"
                                class="pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm w-full"
                                placeholder="Cari nama, passport, NIK...">
                            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        </div>

                        {{-- Status Pembayaran --}}
                        <select name="status_pembayaran"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['statusPembayaranList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('status_pembayaran') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Jenis Kelamin --}}
                        <select name="jenis_kelamin"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['jenisKelaminList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('jenis_kelamin') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Status Kawin --}}
                        <select name="status_kawin"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['statusKawinList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('status_kawin') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Sumber Data --}}
                        <select name="sumber_data"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['sumberDataList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('sumber_data') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Status Passport --}}
                        <select name="status_passport"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['statusPassportList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('status_passport') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Status Dokumen --}}
                        <select name="status_dokumen"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['statusDokumenList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('status_dokumen') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Kelebihan Bayar --}}
                        <select name="has_kelebihan"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['hasKelebihanList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('has_kelebihan') === (string) $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Produk Paket --}}
                        <select name="produk_paket"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['produkPaketList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('produk_paket') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Agent --}}
                        <select name="agent_name"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['agentList'] as $key => $label)
                                <option value="{{ $key }}" {{ request('agent_name') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Bulan Keberangkatan --}}
                        <select name="bulan_keberangkatan"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            <option value="">Semua Bulan</option>
                            @for ($b = 1; $b <= 12; $b++)
                                <option value="{{ $b }}"
                                    {{ request('bulan_keberangkatan') == $b ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::create()->month($b)->translatedFormat('F') }}
                                </option>
                            @endfor
                        </select>

                        {{-- Tahun Keberangkatan --}}
                        <select name="tahun_keberangkatan"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            <option value="">Semua Tahun</option>
                            @for ($y = date('Y'); $y <= date('Y') + 5; $y++)
                                <option value="{{ $y }}"
                                    {{ request('tahun_keberangkatan') == $y ? 'selected' : '' }}>
                                    {{ $y }}
                                </option>
                            @endfor
                        </select>

                        {{-- Tombol Aksi --}}
                        <div class="flex gap-2 items-center md:col-span-2">
                            <button type="submit"
                                class="px-5 py-2 bg-yellow-500 text-white rounded-xl hover:bg-yellow-600 transition text-sm font-medium whitespace-nowrap">
                                <i class="fas fa-filter mr-2"></i> Filter
                            </button>
                            @if (request()->hasAny([
                                    'search',
                                    'status_pembayaran',
                                    'jenis_kelamin',
                                    'status_kawin',
                                    'sumber_data',
                                    'status_passport',
                                    'status_dokumen',
                                    'has_kelebihan',
                                    'produk_paket',
                                    'agent_name',
                                    'bulan_keberangkatan',
                                    'tahun_keberangkatan',
                                ]))
                                <a href="{{ route('transaksional.jamaah.index') }}"
                                    class="px-5 py-2 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition text-sm font-medium whitespace-nowrap">
                                    <i class="fas fa-times mr-1"></i> Reset
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>

            {{-- Table --}}
            <div id="table-container">
                @include('jamaahs.table')
            </div>
        </div>
    </div>
@endsection
