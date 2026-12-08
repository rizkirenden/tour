@extends('layouts.app')

@section('title', 'Keberangkatan - Arrum Tour')
@section('page-title', 'Manajemen Keberangkatan')

@section('breadcrumb')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <span class="text-gray-500">Transaksional</span>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <span class="text-gray-500 font-medium">Keberangkatan</span>
    </li>
@endsection

@section('content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h5 class="text-sm font-semibold text-gray-700">Daftar Keberangkatan</h5>
                <p class="text-xs text-gray-400 mt-0.5">Kelola semua jadwal keberangkatan</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="recalculateAll()"
                    class="inline-flex items-center px-3 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition text-sm font-medium">
                    <i class="fas fa-sync-alt mr-2"></i> Recalculate All
                </button>
                <a href="{{ route('transaksional.departure.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition text-sm font-medium shadow-sm hover:shadow">
                    <i class="fas fa-plus mr-2"></i> Tambah Keberangkatan
                </a>
            </div>
        </div>

        <div class="p-6">
            {{-- Filter --}}
            <div class="mb-4">
                <form action="{{ route('transaksional.departure.index') }}" method="GET" id="filterForm">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        {{-- Search --}}
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}"
                                class="pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm w-full"
                                placeholder="Cari keberangkatan...">
                            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        </div>

                        {{-- Status Keberangkatan --}}
                        <select name="status"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            <option value="">Semua Status</option>
                            @foreach ($statusOptions ?? [] as $status)
                                <option value="{{ $status->id_status }}"
                                    {{ request('status') == $status->id_status ? 'selected' : '' }}>
                                    {{ $status->nama_status }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Produk Paket --}}
                        <select name="produk_paket"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['produkPaketList'] as $key => $label)
                                <option value="{{ $key }}" {{ request('produk_paket') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Bulan --}}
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

                        {{-- Tahun --}}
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

                        {{-- Status Perjalanan --}}
                        <select name="status_perjalanan"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['statusPerjalananList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('status_perjalanan') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Status Kuota --}}
                        <select name="status_kuota"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['statusKuotaList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('status_kuota') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Jumlah Jamaah --}}
                        <select name="jumlah_jamaah"
                            class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                            @foreach ($filterOptions['jumlahJamaahList'] as $key => $label)
                                <option value="{{ $key }}"
                                    {{ request('jumlah_jamaah') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Tombol Aksi --}}
                        <div class="flex gap-2 items-center">
                            <button type="submit"
                                class="px-5 py-2 bg-yellow-500 text-white rounded-xl hover:bg-yellow-600 transition text-sm font-medium whitespace-nowrap">
                                <i class="fas fa-filter mr-2"></i> Filter
                            </button>
                            @if (request()->hasAny([
                                    'search',
                                    'status',
                                    'produk_paket',
                                    'bulan_keberangkatan',
                                    'tahun_keberangkatan',
                                    'status_perjalanan',
                                    'status_kuota',
                                    'jumlah_jamaah',
                                ]))
                                <a href="{{ route('transaksional.departure.index') }}"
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
                @include('departures.table')
            </div>
        </div>
    </div>

    <form id="recalculateAllForm" action="{{ route('transaksional.departure.recalculate-all') }}" method="POST"
        class="hidden">
        @csrf
    </form>
@endsection

@push('scripts')
    <script>
        function recalculateAll() {
            if (confirm('Yakin ingin menghitung ulang semua data keuangan?')) {
                document.getElementById('recalculateAllForm').submit();
            }
        }
    </script>
@endpush
