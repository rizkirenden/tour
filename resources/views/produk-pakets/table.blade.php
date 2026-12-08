<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-200">
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">No</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama Produk
                </th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Kategori
                </th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    Keberangkatan</th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    Harga Per Bulan</th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Durasi
                </th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Umroh Plus
                </th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status
                </th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($data as $index => $item)
                <tr class="hover:bg-gray-50 transition-colors duration-150">
                    <td class="px-4 py-3">
                        <span class="text-sm text-gray-600">{{ $data->firstItem() + $index }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <p class="font-medium text-gray-800">{{ $item->nama_produk }}</p>
                        @if ($item->deskripsi)
                            <p class="text-xs text-gray-400 mt-0.5">{{ Str::limit($item->deskripsi, 50) }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-sm text-gray-600">{{ $item->kategori ?? '-' }}</span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if ($item->keberangkatan->count() > 0)
                            <span
                                class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-700"
                                title="{{ $item->keberangkatan->sortBy(['tahun', 'bulan'])->map(fn($k) => $k->bulan_formatted . ' ' . $k->tahun)->join(', ') }}">
                                <i class="fas fa-plane-departure mr-1"></i>
                                {{ $item->keberangkatan->count() }}
                            </span>
                        @else
                            <span class="text-xs text-gray-400">-</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if ($item->hargaBulanan->count() > 0)
                            <span
                                class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                                <i class="fas fa-calendar-alt mr-1"></i>
                                {{ $item->hargaBulanan->count() }}
                            </span>
                        @else
                            <span class="text-xs text-gray-400">-</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="text-sm font-medium text-gray-700">{{ $item->durasi_hari }} Hari</span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span
                            class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $item->include_tur ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $item->include_tur ? 'Ya' : 'Tidak' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <button onclick="toggleStatus({{ $item->id_produk }})"
                            class="px-3 py-1 rounded-lg text-xs font-medium transition-all duration-200 {{ $item->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-red-100 text-red-700 hover:bg-red-200' }}">
                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                        <form id="status-form-{{ $item->id_produk }}"
                            action="{{ route('master.produk.toggle-status', $item->id_produk) }}" method="POST"
                            class="hidden">
                            @csrf
                            @method('PATCH')
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-center gap-1.5">
                            <a href="{{ route('master.produk.show', $item->id_produk) }}"
                                class="p-2 text-blue-500 hover:bg-blue-50 rounded-lg transition-all duration-200">
                                <i class="fas fa-eye text-sm"></i>
                            </a>
                            <a href="{{ route('master.produk.edit', $item->id_produk) }}"
                                class="p-2 text-amber-500 hover:bg-amber-50 rounded-lg transition-all duration-200">
                                <i class="fas fa-edit text-sm"></i>
                            </a>
                            <button onclick="confirmDelete({{ $item->id_produk }})"
                                class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition-all duration-200">
                                <i class="fas fa-trash text-sm"></i>
                            </button>
                            <form id="delete-form-{{ $item->id_produk }}"
                                action="{{ route('master.produk.destroy', $item->id_produk) }}" method="POST"
                                class="hidden">
                                @csrf @method('DELETE')
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-4 py-12 text-center">
                        <div class="flex flex-col items-center">
                            <div class="w-16 h-16 bg-gray-100 rounded-2xl flex items-center justify-center mb-3">
                                <i class="fas fa-inbox text-gray-300 text-3xl"></i>
                            </div>
                            <p class="text-gray-500 font-medium">Belum ada data produk</p>
                            <p class="text-gray-400 text-sm mt-1">
                                @if (request('search') ||
                                        request('kategori') ||
                                        request('bulan_keberangkatan') ||
                                        request('tahun_keberangkatan') ||
                                        request('include_tur') !== null)
                                    Tidak ada hasil untuk filter yang dipilih
                                @else
                                    Klik tombol "Tambah Produk" untuk menambahkan
                                @endif
                            </p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 px-2">
    {{ $data->withQueryString()->links() }}
</div>

@push('scripts')
    <script>
        function confirmDelete(id) {
            if (confirm('Yakin ingin menghapus produk ini?')) {
                document.getElementById('delete-form-' + id).submit();
            }
        }

        function toggleStatus(id) {
            if (confirm('Ubah status produk ini?')) {
                document.getElementById('status-form-' + id).submit();
            }
        }
    </script>
@endpush
