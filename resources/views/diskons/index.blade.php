@extends('layouts.app')

@section('title', 'Diskon - Arrum Tour')
@section('page-title', 'Diskon')

@section('breadcrumb')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <span class="text-gray-500">Master Data</span>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2 text-xs"></i>
        <span class="text-gray-500 font-medium">Diskon</span>
    </li>
@endsection

@section('content')
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h5 class="text-sm font-semibold text-gray-700">Daftar Diskon</h5>
                <p class="text-xs text-gray-400 mt-0.5">Kelola semua diskon</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs text-gray-500">
                    Total: <span class="font-medium text-gray-700">{{ $data->total() }}</span> diskon
                </span>
                <a href="{{ route('master.diskon.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition text-sm font-medium shadow-sm hover:shadow">
                    <i class="fas fa-plus mr-2"></i> Tambah Diskon
                </a>
            </div>
        </div>

        <div class="p-6">
            {{-- Filter --}}
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <form action="{{ route('master.diskon.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}"
                            class="pl-10 pr-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm w-64"
                            placeholder="Cari diskon...">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    </div>

                    <select name="status_kuota"
                        class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                        @foreach ($statusKuotaList as $key => $label)
                            <option value="{{ $key }}" {{ request('status_kuota') == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <select name="produk"
                        class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                        @foreach ($produkOptions as $key => $label)
                            <option value="{{ $key }}" {{ request('produk') == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <select name="pernah_reset"
                        class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 text-sm">
                        @foreach ($pernahResetList as $key => $label)
                            <option value="{{ $key }}"
                                {{ request('pernah_reset') === (string) $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit"
                        class="px-4 py-2 bg-yellow-500 text-white rounded-xl hover:bg-yellow-600 transition text-sm">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>

                    @if (request('search') || request('status_kuota') || request('produk') || request('pernah_reset') !== null)
                        <a href="{{ route('master.diskon.index') }}" class="text-sm text-gray-500 hover:text-gray-700">
                            <i class="fas fa-times mr-1"></i> Reset
                        </a>
                    @endif
                </form>
            </div>

            {{-- Table --}}
            @include('diskons.table')
        </div>
    </div>
@endsection
