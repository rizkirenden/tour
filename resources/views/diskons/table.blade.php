<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-200">
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">No</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nama Diskon
                </th>
                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Nilai
                    Diskon</th>
                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Berlaku
                    Untuk</th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Kuota</th>
                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Reset</th>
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
                        <p class="font-medium text-gray-800">{{ $item->nama_diskon }}</p>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <span class="text-sm font-bold text-yellow-600">{{ $item->nilai_diskon_formatted }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-sm text-gray-600">{{ $item->berlaku_untuk_produk ?? 'Semua Produk' }}</span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if ($item->kuota)
                            <div class="flex flex-col items-center">
                                <span
                                    class="text-sm text-gray-600">{{ $item->sudah_digunakan }}/{{ $item->kuota }}</span>
                                <span
                                    class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $item->status_kuota_color }}">
                                    {{ $item->status_kuota }}
                                </span>
                            </div>
                        @else
                            <span class="text-sm text-gray-400">Unlimited</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span
                            class="inline-flex px-2.5 py-1 bg-purple-100 text-purple-700 rounded-lg text-xs font-semibold">
                            {{ $item->reset_count }} kali
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-center gap-1.5">
                            <a href="{{ route('master.diskon.show', $item->id_diskon) }}"
                                class="p-2 text-blue-500 hover:bg-blue-50 rounded-lg transition-all duration-200"
                                title="Detail">
                                <i class="fas fa-eye text-sm"></i>
                            </a>
                            <a href="{{ route('master.diskon.edit', $item->id_diskon) }}"
                                class="p-2 text-amber-500 hover:bg-amber-50 rounded-lg transition-all duration-200"
                                title="Edit">
                                <i class="fas fa-edit text-sm"></i>
                            </a>
                            <a href="{{ route('master.diskon.riwayat', $item->id_diskon) }}"
                                class="p-2 text-purple-500 hover:bg-purple-50 rounded-lg transition-all duration-200"
                                title="Riwayat Reset">
                                <i class="fas fa-history text-sm"></i>
                            </a>
                            <button onclick="confirmDelete({{ $item->id_diskon }})"
                                class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition-all duration-200"
                                title="Hapus">
                                <i class="fas fa-trash text-sm"></i>
                            </button>
                            <form id="delete-form-{{ $item->id_diskon }}"
                                action="{{ route('master.diskon.destroy', $item->id_diskon) }}" method="POST"
                                class="hidden">
                                @csrf @method('DELETE')
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-12 text-center">
                        <div class="flex flex-col items-center">
                            <div class="w-16 h-16 bg-gray-100 rounded-2xl flex items-center justify-center mb-3">
                                <i class="fas fa-tags text-gray-300 text-3xl"></i>
                            </div>
                            <p class="text-gray-500 font-medium">Belum ada data diskon</p>
                            <p class="text-gray-400 text-sm mt-1">
                                @if (request('search') || request('status_kuota') || request('produk') || request('pernah_reset') !== null)
                                    Tidak ada hasil untuk filter yang dipilih
                                @else
                                    Klik tombol "Tambah Diskon" untuk menambahkan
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
            if (confirm('Yakin ingin menghapus diskon ini?\nSemua riwayat reset juga akan dihapus!')) {
                document.getElementById('delete-form-' + id).submit();
            }
        }
    </script>
@endpush
