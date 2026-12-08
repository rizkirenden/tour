<?php

namespace App\Http\Controllers\Transaksional;

use App\Http\Controllers\Controller;
use App\Services\DepartureService;
use App\Models\Departure;
use App\Models\Jamaah;
use App\Models\ProdukPaket;
use App\Models\Kamar;
use App\Models\DepartureJamaah;
use App\Models\DeparturePerlengkapan;
use App\Models\DepartureJenisTransaksi;
use App\Models\DeparturePaketTourHotel;
use App\Models\Hotel;
use App\Models\JenisTransaksi;
use App\Models\Perlengkapan;
use App\Models\PerlengkapanJamaah;
use Illuminate\Http\Request;
use App\Models\DepartureJenisTransaksiJamaah;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\ManifestSikopatExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DepartureController extends Controller
{
    protected $service;

    public function __construct(DepartureService $service)
    {
        $this->service = $service;
    }

    /**
     * Blok semua aksi jika perjalanan sudah SELESAI.
     */
    private function assertUnlocked($id): void
    {
        if ($id === null) return;
        $departure = Departure::find($id);
        if ($departure && $departure->perjalanan_selesai) {
            abort(403, 'Perjalanan sudah SELESAI. Data terkunci. Klik "Batalkan Selesai" untuk membuka.');
        }
    }

    /**
     * Helper response error (JSON atau redirect back).
     */
    private function respondError(Request $request, string $message, array $errors = [])
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'errors'  => $errors,
            ], 422);
        }
        return back()->withErrors($errors ?: ['error' => $message])->withInput();
    }

    // ================================================================
    // MARK SELESAI / BATALKAN SELESAI
    // ================================================================

    public function markSelesai(Request $request, $id)
    {
        try {
            $this->service->markPerjalananSelesai($id, Auth::id());
            return redirect()->route('transaksional.departure.show', $id)
                ->with('success', 'Perjalanan ditandai SELESAI. Semua data terkunci.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function batalkanSelesai(Request $request, $id)
    {
        try {
            $this->service->batalkanPerjalananSelesai($id);
            return redirect()->route('transaksional.departure.show', $id)
                ->with('success', 'Status SELESAI dibatalkan. Data dapat diedit kembali.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // ================================================================
    // CRUD DEPARTURE
    // ================================================================

   public function index(Request $request)
{
    // 1. Whitelist filter
    $filters = $request->only([
        'search', 'status', 'produk_paket',
        'bulan_keberangkatan', 'tahun_keberangkatan',
        'status_perjalanan', 'status_kuota', 'jumlah_jamaah',
    ]);
    $data = $this->service->getAll($filters);

    // 2. Opsi dropdown
    $statusOptions     = $this->service->getStatusOptions();
    $filterOptions     = $this->service->getFilterOptions();

    // 3. Handle AJAX (partial table)
    if ($request->ajax()) {
        return view('departures.table', compact('data', 'statusOptions', 'filterOptions'));
    }

    return view('departures.index', compact('data', 'statusOptions', 'filterOptions'));
}

    public function create()
    {
        $produkOptions   = $this->service->getProdukOptions();
        $statusOptions   = $this->service->getStatusOptions();
        $maskapaiOptions = $this->service->getMaskapaiOptions();
        $hotelOptions    = $this->service->getHotelOptions();
        $jamaahs         = $this->service->getAvailableJamaahs();

        return view('departures.create', compact(
            'produkOptions',
            'statusOptions',
            'maskapaiOptions',
            'hotelOptions',
            'jamaahs'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_produk'              => 'required|exists:produk_pakets,id_produk',
            'nama_keberangkatan'     => 'required|string|max:100',
            'tanggal_keberangkatan'  => 'required|date',
            'tanggal_kepulangan'     => 'required|date|after:tanggal_keberangkatan',
            'bulan_keberangkatan'    => 'nullable|integer|min:1|max:12',
            'tahun_keberangkatan'    => 'nullable|integer|min:2000|max:' . (date('Y') + 10),
            'kuota'                  => 'required|integer|min:1',
            'id_status'              => 'nullable|exists:status_keberangkatans,id_status',
        ]);

        $departure = $this->service->create($validated);

        return redirect()->route('transaksional.departure.show', $departure->id_departure)
            ->with('success', "Keberangkatan '{$departure->nama_keberangkatan}' berhasil dibuat! Silakan lengkapi data lainnya.");
    }

    public function show($id)
    {
        $departure              = $this->service->getById($id);
        $maskapaiOptions        = $this->service->getMaskapaiOptions();
        $hotelOptions           = $this->service->getHotelOptions();
        $jamaahs                = $this->service->getAllJamaahsForSelection($id);
        $perlengkapanOptions    = $this->service->getPerlengkapanOptionsForDeparture($id);
        $jenisTransaksiOptions  = $this->service->getAvailableJenisTransaksi($id);

        if ($departure->produk && $departure->produk->paketTour) {
            $departure->produk->paketTour->load('hotels.kamars');
        }

        return view('departures.show', compact(
            'departure',
            'maskapaiOptions',
            'hotelOptions',
            'jamaahs',
            'perlengkapanOptions',
            'jenisTransaksiOptions'
        ));
    }

    public function edit($id)
    {
        $departure     = $this->service->getById($id);
        $produkOptions = $this->service->getProdukOptions();
        $statusOptions = $this->service->getStatusOptions();

        return view('departures.edit', compact(
            'departure',
            'produkOptions',
            'statusOptions'
        ));
    }

    public function update(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $validated = $request->validate([
            'id_produk'              => 'required|exists:produk_pakets,id_produk',
            'nama_keberangkatan'     => 'required|string|max:100',
            'tanggal_keberangkatan'  => 'required|date',
            'tanggal_kepulangan'     => 'required|date|after:tanggal_keberangkatan',
            'bulan_keberangkatan'    => 'nullable|integer|min:1|max:12',
            'tahun_keberangkatan'    => 'nullable|integer|min:2000|max:' . (date('Y') + 10),
            'kuota'                  => 'required|integer|min:1',
            'id_status'              => 'nullable|exists:status_keberangkatans,id_status',
        ]);

        $departure = $this->service->update($id, $validated);

        return redirect()->route('transaksional.departure.show', $id)
            ->with('success', "Informasi dasar keberangkatan berhasil diperbarui! (Produk: {$departure->produk_paket})");
    }

    public function destroy($id)
    {
        $this->assertUnlocked($id);

        $nama = $this->service->delete($id);

        return redirect()->route('transaksional.departure.index')
            ->with('success', "Keberangkatan '{$nama}' berhasil dihapus!");
    }

    public function syncProdukSnapshot(Request $request, $id = null)
    {
        $this->assertUnlocked($id);

        try {
            $result = $this->service->syncProdukSnapshot($id);

            $message = "Sinkronisasi produk selesai. "
                . "Departure di-update: {$result['departures_updated']}, "
                . "Jamaah di-update: {$result['jamaahs_updated']}.";

            if ($id) {
                return redirect()->route('transaksional.departure.show', $id)
                    ->with('success', $message);
            }

            return redirect()->route('transaksional.departure.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal sinkronisasi produk: ' . $e->getMessage());
        }
    }

    public function updateHargaAsliUpgrade(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $jumlahRaw = preg_replace('/[^\d]/', '', $request->input('harga_asli_upgrade_total'));
        $request->merge(['harga_asli_upgrade_total' => (int) $jumlahRaw]);

        $validated = $request->validate([
            'harga_asli_upgrade_total' => 'required|integer|min:0',
        ]);

        try {
            $departure = $this->service->updateHargaAsliUpgrade($id, $validated['harga_asli_upgrade_total']);

            $selisih = $departure->selisih_upgrade_hotel;
            $status  = $selisih > 0 ? 'PROFIT' : ($selisih < 0 ? 'MINUS' : 'SAMA');

            return redirect()->route('transaksional.departure.show', $id)
                ->with('success', "Harga asli upgrade berhasil disimpan! Selisih: {$status} Rp " . number_format(abs($selisih), 0, ',', '.'));
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menyimpan harga asli: ' . $e->getMessage());
        }
    }

    public function syncAll($id)
    {
        $this->assertUnlocked($id);

        try {
            $departure = $this->service->syncAllDepartureData($id);

            return redirect()->route('transaksional.departure.show', $id)
                ->with('success', 'Semua data berhasil disinkronisasi! Perlengkapan dan jenis transaksi telah diperbarui dengan jumlah jamaah terbaru (' . $departure->jamaahs->count() . ' jamaah).');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal sinkronisasi: ' . $e->getMessage());
        }
    }

    public function syncJamaahs($id)
    {
        $this->assertUnlocked($id);

        try {
            $availableJamaahs = $this->service->getAvailableJamaahsForSync($id);
            $departure        = $this->service->getById($id);
            $currentJamaahIds = $departure->jamaahs->pluck('id_jamaah')->toArray();

            $newJamaahs = $availableJamaahs->filter(function ($jamaah) use ($currentJamaahIds) {
                return !in_array($jamaah->id_jamaah, $currentJamaahIds);
            });

            session()->put('sync_jamaah_' . $id, $newJamaahs->pluck('id_jamaah')->toArray());

            $message = $newJamaahs->count() > 0
                ? $newJamaahs->count() . ' jamaah baru ditemukan. Silakan buka "Atur Daftar Jamaah" untuk menambahkannya.'
                : 'Tidak ada jamaah baru yang tersedia.';

            return redirect()->route('transaksional.departure.show', $id)
                ->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal sync jamaah: ' . $e->getMessage());
        }
    }

    public function getJamaahByProduk($idProduk)
    {
        $produk = ProdukPaket::find($idProduk);

        if (!$produk) {
            return response()->json([
                'html'  => '<p class="text-sm text-gray-400 col-span-3 text-center py-4">Produk tidak ditemukan</p>',
                'count' => 0
            ]);
        }

        $subquery = DepartureJamaah::select('id_jamaah')
            ->join('departures', 'departures.id_departure', '=', 'departure_jamaahs.id_departure')
            ->join('status_keberangkatans', 'status_keberangkatans.id_status', '=', 'departures.id_status')
            ->whereIn('status_keberangkatans.nama_status', ['Aktif', 'Berangkat']);

        $jamaahs = Jamaah::where('produk_paket', $produk->nama_produk)
            ->whereNotIn('id_jamaah', $subquery)
            ->orderBy('nama_lengkap')
            ->get();

        $html = '';
        if ($jamaahs->count() > 0) {
            foreach ($jamaahs as $jamaah) {
                $html .= '
                <label class="flex items-center p-2 border border-gray-200 rounded-lg hover:bg-gray-50 transition cursor-pointer">
                    <input type="checkbox" name="jamaah_ids[]" value="' . $jamaah->id_jamaah . '"
                        class="jamaah-checkbox w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500">
                    <div class="ml-2">
                        <p class="text-sm font-medium text-gray-700">' . $jamaah->nama_lengkap . '</p>
                        <p class="text-xs text-gray-400">' . $jamaah->produk_paket . ' | ' . $jamaah->status_pembayaran . '</p>
                    </div>
                </label>';
            }
        } else {
            $html = '<p class="text-sm text-gray-400 col-span-3 text-center py-4">
                        Tidak ada jamaah dengan produk ' . $produk->nama_produk . ' yang tersedia.
                    </p>';
        }

        return response()->json([
            'html'   => $html,
            'count'  => $jamaahs->count(),
            'produk' => $produk->nama_produk
        ]);
    }

    public function getKamarsByHotel($idHotel)
    {
        $kamars = Kamar::where('id_hotel', $idHotel)
            ->orderBy('tipe_kamar')
            ->get();

        return response()->json($kamars);
    }

    public function getKamarsByHotelWithSelected($idHotel, $departureId)
    {
        $hotel = Hotel::find($idHotel);

        if (!$hotel) {
            return response()->json([
                'html'  => '<p class="text-sm text-gray-400 col-span-2 text-center py-4">Hotel tidak ditemukan</p>',
                'count' => 0
            ]);
        }

        $departure = $this->service->getById($departureId);

        $selectedKamars = [];
        $details = collect();

        if ($idHotel == $departure->id_hotel_mekkah) {
            $selectedKamars = $departure->hotelMekkahDetails->pluck('id_kamar')->toArray();
            $details        = $departure->hotelMekkahDetails;
        } elseif ($idHotel == $departure->id_hotel_madinah) {
            $selectedKamars = $departure->hotelMadinahDetails->pluck('id_kamar')->toArray();
            $details        = $departure->hotelMadinahDetails;
        } elseif ($idHotel == $departure->id_hotel_transit) {
            $selectedKamars = $departure->hotelTransitDetails->pluck('id_kamar')->toArray();
            $details        = $departure->hotelTransitDetails;
        }

        $kamars = Kamar::where('id_hotel', $idHotel)
            ->orderBy('tipe_kamar')
            ->get();

        $html = '';
        if ($kamars->count() > 0) {
            foreach ($kamars as $kamar) {
                $isChecked = in_array($kamar->id_kamar, $selectedKamars) ? 'checked' : '';
                $detail    = $details->where('id_kamar', $kamar->id_kamar)->first();

                $jumlah  = $detail->jumlah_kamar ?? 1;
                $harga   = $detail->harga_per_malam ?? 0;
                $durasi  = $detail->durasi_menginap ?? 1;
                $catatan = $detail->catatan ?? '';

                $html .= '
            <div class="kamar-item p-3 border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                <div class="flex items-start gap-3">
                    <input type="checkbox" name="kamar_ids[]" value="' . $kamar->id_kamar . '" ' . $isChecked . '
                        class="kamar-checkbox w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500 mt-1">
                    <div class="flex-1">
                        <div class="flex items-center justify-between">
                            <p class="font-medium text-gray-700">' . $kamar->tipe_kamar . '</p>
                            <span class="text-xs text-gray-500">Kapasitas: ' . $kamar->kapasitas . ' orang</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <div>
                                <label class="text-xs text-gray-500">Jumlah Kamar</label>
                                <input type="number" name="kamar_jumlah[' . $kamar->id_kamar . ']" value="' . $jumlah . '"
                                    class="kamar-jumlah w-full px-2 py-1 border border-gray-200 rounded text-sm"
                                    min="1">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500">Harga/Malam</label>
                                <div class="relative">
                                    <span class="absolute left-2 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rp</span>
                                    <input type="text"
                                        name="kamar_harga_display[' . $kamar->id_kamar . ']"
                                        id="kamar_harga_display_' . $kamar->id_kamar . '"
                                        value="' . ($harga > 0 ? 'Rp ' . number_format($harga, 0, ',', '.') : 'Rp 0') . '"
                                        class="kamar-harga w-full pl-8 pr-2 py-1 border border-gray-200 rounded text-sm"
                                        placeholder="Rp 0"
                                        oninput="formatRupiahHotel(this, ' . $kamar->id_kamar . ')">
                                    <input type="hidden"
                                        name="kamar_harga[' . $kamar->id_kamar . ']"
                                        id="kamar_harga_' . $kamar->id_kamar . '"
                                        value="' . $harga . '">
                                </div>
                            </div>
                        </div>
                        <div class="mt-2">
                            <label class="text-xs text-gray-500">Durasi Menginap (Malam)</label>
                            <input type="number" name="kamar_durasi[' . $kamar->id_kamar . ']" value="' . $durasi . '"
                                class="kamar-durasi w-full px-2 py-1 border border-gray-200 rounded text-sm"
                                min="1">
                        </div>
                        <div class="mt-2">
                            <label class="text-xs text-gray-500">Catatan</label>
                            <input type="text" name="kamar_catatan[' . $kamar->id_kamar . ']" value="' . $catatan . '"
                                class="kamar-catatan w-full px-2 py-1 border border-gray-200 rounded text-sm"
                                placeholder="Catatan untuk tipe kamar ini">
                        </div>
                    </div>
                </div>
            </div>';
            }
        } else {
            $html = '<p class="text-sm text-gray-400 col-span-2 text-center py-4">Tidak ada tipe kamar untuk hotel ini</p>';
        }

        return response()->json([
            'html'  => $html,
            'count' => $kamars->count(),
            'hotel' => $hotel->nama_hotel
        ]);
    }

    public function getKamarsByHotelForTour($idHotel, $departureId)
    {
        $hotel = Hotel::find($idHotel);

        if (!$hotel) {
            return response()->json([
                'html'  => '<p class="text-sm text-gray-400 col-span-2 text-center py-4">Hotel tidak ditemukan</p>',
                'count' => 0
            ]);
        }

        $existingItems = DeparturePaketTourHotel::where('id_departure', $departureId)
            ->where('id_hotel', $idHotel)
            ->get();

        $selectedKamars = $existingItems->pluck('id_kamar')->filter()->toArray();

        $kamars = Kamar::where('id_hotel', $idHotel)
            ->orderBy('tipe_kamar')
            ->get();

        $html = '';
        if ($kamars->count() > 0) {
            foreach ($kamars as $kamar) {
                $isChecked = in_array($kamar->id_kamar, $selectedKamars) ? 'checked' : '';
                $existing  = $existingItems->where('id_kamar', $kamar->id_kamar)->first();

                $jumlah  = $existing->jumlah_kamar ?? 1;
                $harga   = $existing->harga_per_malam ?? 0;
                $durasi  = $existing->durasi_menginap ?? 1;
                $catatan = $existing->catatan ?? '';

                $html .= '
            <div class="kamar-item p-3 border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                <div class="flex items-start gap-3">
                    <input type="checkbox" name="paket_tour_hotels[INDEX][tipe_kamar_ids][]" value="' . $kamar->id_kamar . '" ' . $isChecked . '
                        class="kamar-checkbox w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500 mt-1">
                    <div class="flex-1">
                        <div class="flex items-center justify-between">
                            <p class="font-medium text-gray-700">' . $kamar->tipe_kamar . '</p>
                            <span class="text-xs text-gray-500">Kapasitas: ' . $kamar->kapasitas . ' orang</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <div>
                                <label class="text-xs text-gray-500">Jumlah Kamar</label>
                                <input type="number" name="paket_tour_hotels[INDEX][kamar_jumlah][' . $kamar->id_kamar . ']" value="' . $jumlah . '"
                                    class="kamar-jumlah w-full px-2 py-1 border border-gray-200 rounded text-sm"
                                    min="1">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500">Harga/Malam</label>
                                <div class="relative">
                                    <span class="absolute left-2 top-1/2 -translate-y-1/2 text-gray-400 text-xs">Rp</span>
                                    <input type="text"
                                        name="paket_tour_hotels[INDEX][kamar_harga_display][' . $kamar->id_kamar . ']"
                                        id="tour_kamar_harga_display_' . $kamar->id_kamar . '_INDEX"
                                        value="' . ($harga > 0 ? 'Rp ' . number_format($harga, 0, ',', '.') : 'Rp 0') . '"
                                        class="kamar-harga w-full pl-8 pr-2 py-1 border border-gray-200 rounded text-sm"
                                        placeholder="Rp 0"
                                        oninput="formatRupiahHotelTourKamar(this, ' . $kamar->id_kamar . ', INDEX)">
                                    <input type="hidden"
                                        name="paket_tour_hotels[INDEX][kamar_harga][' . $kamar->id_kamar . ']"
                                        id="tour_kamar_harga_' . $kamar->id_kamar . '_INDEX"
                                        value="' . $harga . '">
                                </div>
                            </div>
                        </div>
                        <div class="mt-2">
                            <label class="text-xs text-gray-500">Durasi Menginap (Malam)</label>
                            <input type="number" name="paket_tour_hotels[INDEX][kamar_durasi][' . $kamar->id_kamar . ']" value="' . $durasi . '"
                                class="kamar-durasi w-full px-2 py-1 border border-gray-200 rounded text-sm"
                                min="1">
                        </div>
                        <div class="mt-2">
                            <label class="text-xs text-gray-500">Catatan</label>
                            <input type="text" name="paket_tour_hotels[INDEX][kamar_catatan][' . $kamar->id_kamar . ']" value="' . $catatan . '"
                                class="kamar-catatan w-full px-2 py-1 border border-gray-200 rounded text-sm"
                                placeholder="Catatan untuk tipe kamar ini">
                        </div>
                    </div>
                </div>
            </div>';
            }
        } else {
            $html = '<p class="text-sm text-gray-400 col-span-2 text-center py-4">Tidak ada tipe kamar untuk hotel ini</p>';
        }

        return response()->json([
            'html'  => $html,
            'count' => $kamars->count(),
            'hotel' => $hotel->nama_hotel
        ]);
    }

    // ================================================================
    // PERLENGKAPAN
    // ================================================================

    /**
     * ✅ AJAX: detail perlengkapan untuk modal detail
     */
    public function getPerlengkapanDetail($perlengkapanId)
    {
        $departurePerlengkapan = DeparturePerlengkapan::with([
            'perlengkapan',
            'perlengkapanJamaahs.jamaah',
            'departure',
        ])->findOrFail($perlengkapanId);

        $jamaahs     = $departurePerlengkapan->perlengkapanJamaahs;
        $total       = $jamaahs->count();
        $sudahTerima = $jamaahs->where('status_terima', 'Sudah Diterima')->count();
        $belumTerima = $total - $sudahTerima;
        $departurePerlengkapanId = $departurePerlengkapan->id;
        $departureId = $departurePerlengkapan->id_departure;
        $locked      = (bool) ($departurePerlengkapan->departure->perjalanan_selesai ?? false);

        $html = '
        <div class="mb-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-gray-800">' . $departurePerlengkapan->perlengkapan->nama_perlengkapan . '</p>
                    <p class="text-xs text-gray-400">' . $departurePerlengkapan->jumlah_per_jamaah . ' per jamaah · ' . $departurePerlengkapan->harga_satuan_formatted . '</p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-bold text-yellow-600">' . $departurePerlengkapan->total_harga_formatted . '</p>
                    <p class="text-xs text-gray-400">Total Harga</p>
                </div>
            </div>
            <div class="mt-2 flex items-center gap-4 text-sm">
                <span class="text-green-600"><i class="fas fa-check-circle mr-1"></i> ' . $sudahTerima . ' Sudah Diterima</span>
                <span class="text-yellow-600"><i class="fas fa-clock mr-1"></i> ' . $belumTerima . ' Belum Diterima</span>
                <span class="text-gray-500">Total: ' . $total . ' jamaah</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                <div class="h-2 rounded-full ' . ($sudahTerima == $total ? 'bg-green-500' : 'bg-yellow-500') . '"
                    style="width: ' . ($total > 0 ? round(($sudahTerima / $total) * 100) : 0) . '%"></div>
            </div>
        </div>';

        if (!$locked) {
            $html .= '
        <div class="flex items-center justify-between mb-3 pb-3 border-b border-gray-200">
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" id="perlengkapan-check-all-' . $departurePerlengkapanId . '"
                    class="perlengkapan-check-all w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500">
                <span class="text-xs font-medium text-gray-700">Pilih Semua</span>
            </label>
            <div class="flex items-center gap-2">
                <button type="button"
                    onclick="bulkUpdatePerlengkapanStatus(' . $departurePerlengkapanId . ', ' . $departureId . ', \'Sudah Diterima\')"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-green-500 text-white text-xs rounded-lg hover:bg-green-600 transition">
                    <i class="fas fa-check-double"></i> Terima Terpilih
                </button>
                <button type="button"
                    onclick="bulkUpdatePerlengkapanStatus(' . $departurePerlengkapanId . ', ' . $departureId . ', \'Belum Diterima\')"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-yellow-500 text-white text-xs rounded-lg hover:bg-yellow-600 transition">
                    <i class="fas fa-undo"></i> Batalkan Terpilih
                </button>
            </div>
        </div>';
        }

        $html .= '
        <div class="border-t border-gray-200 pt-4">
            <p class="text-xs font-medium text-gray-500 mb-3">Daftar Jamaah:</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2" id="perlengkapan-jamaah-list-' . $departurePerlengkapanId . '">';

        foreach ($jamaahs as $item) {
            $statusClass = $item->status_terima == 'Sudah Diterima' ? 'bg-green-50 border-green-200' : 'bg-yellow-50 border-yellow-200';
            $statusIcon = $item->status_terima == 'Sudah Diterima'
                ? '<span class="text-green-500"><i class="fas fa-check-circle"></i></span>'
                : '<span class="text-yellow-500"><i class="fas fa-clock"></i></span>';
            $statusText = $item->status_terima == 'Sudah Diterima'
                ? '<span class="text-green-600 text-xs">Sudah Diterima</span>'
                : '<span class="text-yellow-600 text-xs">Belum Diterima</span>';

            $toggleBtn = $locked ? '' : '
                    <button type="button"
                        onclick="togglePerlengkapanStatusJamaah(' . $departurePerlengkapanId . ', ' . $item->id_jamaah . ', \'' . $item->status_terima . '\')"
                        class="text-blue-500 hover:text-blue-700 text-xs" title="Ubah Status">
                        <i class="fas fa-sync-alt"></i>
                    </button>';

            $checkbox = $locked ? '' : '<input type="checkbox"
                        class="perlengkapan-jamaah-checkbox w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500 flex-shrink-0"
                        value="' . $item->id_jamaah . '">';

            $html .= '
            <div class="flex items-center justify-between p-2 rounded-lg border ' . $statusClass . ' perlengkapan-jamaah-item"
                data-jamaah-id="' . $item->id_jamaah . '"
                data-departure-perlengkapan-id="' . $departurePerlengkapanId . '">
                <div class="flex items-center gap-2 flex-1 min-w-0">
                    ' . $checkbox . '
                    ' . $statusIcon . '
                    <span class="text-sm font-medium text-gray-700 truncate">' . $item->jamaah->nama_lengkap . '</span>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    ' . $statusText . '
                    ' . $toggleBtn . '
                </div>
            </div>';
        }

        $html .= '
            </div>
        </div>';

        return response()->json([
            'html'              => $html,
            'nama_perlengkapan' => $departurePerlengkapan->perlengkapan->nama_perlengkapan,
            'departure_id'      => $departureId,
            'locked'            => $locked,
        ]);
    }

    public function getJenisTransaksiDetail($departureJenisTransaksiId)
    {
        $departureJenisTransaksi = $this->service->getJenisTransaksiDetail($departureJenisTransaksiId);

        $jamaahs     = $departureJenisTransaksi->departureJenisTransaksiJamaahs;
        $total       = $jamaahs->count();
        $sudahTerima = $jamaahs->where('status_terima', 'Sudah Diterima')->count();
        $belumTerima = $total - $sudahTerima;
        $departureJenisTransaksiId = $departureJenisTransaksi->id;
        $departureId = $departureJenisTransaksi->id_departure;
        $locked      = (bool) ($departureJenisTransaksi->departure->perjalanan_selesai ?? false);

        $html = '
        <div class="mb-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-gray-800">' . $departureJenisTransaksi->jenisTransaksi->nama . '</p>
                    <p class="text-xs text-gray-400">Total: ' . $departureJenisTransaksi->total_harga_formatted . ' · Rp ' . number_format($departureJenisTransaksi->harga_satuan, 0, ',', '.') . ' / jamaah</p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-bold text-purple-600">' . $departureJenisTransaksi->total_harga_formatted . '</p>
                    <p class="text-xs text-gray-400">Total Harga</p>
                </div>
            </div>
            <div class="mt-2 flex items-center gap-4 text-sm">
                <span class="text-green-600"><i class="fas fa-check-circle mr-1"></i> ' . $sudahTerima . ' Sudah Diterima</span>
                <span class="text-yellow-600"><i class="fas fa-clock mr-1"></i> ' . $belumTerima . ' Belum Diterima</span>
                <span class="text-gray-500">Total: ' . $total . ' jamaah</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                <div class="h-2 rounded-full ' . ($sudahTerima == $total ? 'bg-green-500' : 'bg-yellow-500') . '"
                    style="width: ' . ($total > 0 ? round(($sudahTerima / $total) * 100) : 0) . '%"></div>
            </div>
        </div>';

        if (!$locked) {
            $html .= '
        <div class="flex items-center justify-between mb-3 pb-3 border-b border-gray-200">
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" id="jenis-transaksi-check-all-' . $departureJenisTransaksiId . '"
                    class="jenis-transaksi-check-all w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500">
                <span class="text-xs font-medium text-gray-700">Pilih Semua</span>
            </label>
            <div class="flex items-center gap-2">
                <button type="button"
                    onclick="bulkUpdateJenisTransaksiStatus(' . $departureJenisTransaksiId . ', ' . $departureId . ', \'Sudah Diterima\')"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-green-500 text-white text-xs rounded-lg hover:bg-green-600 transition">
                    <i class="fas fa-check-double"></i> Terima Terpilih
                </button>
                <button type="button"
                    onclick="bulkUpdateJenisTransaksiStatus(' . $departureJenisTransaksiId . ', ' . $departureId . ', \'Belum Diterima\')"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-yellow-500 text-white text-xs rounded-lg hover:bg-yellow-600 transition">
                    <i class="fas fa-undo"></i> Batalkan Terpilih
                </button>
            </div>
        </div>';
        }

        $html .= '
        <div class="border-t border-gray-200 pt-4">
            <p class="text-xs font-medium text-gray-500 mb-3">Daftar Jamaah:</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2" id="jenis-transaksi-jamaah-list-' . $departureJenisTransaksiId . '">';

        foreach ($jamaahs as $item) {
            $statusClass = $item->status_terima == 'Sudah Diterima' ? 'bg-green-50 border-green-200' : 'bg-yellow-50 border-yellow-200';
            $statusIcon = $item->status_terima == 'Sudah Diterima'
                ? '<span class="text-green-500"><i class="fas fa-check-circle"></i></span>'
                : '<span class="text-yellow-500"><i class="fas fa-clock"></i></span>';
            $statusText = $item->status_terima == 'Sudah Diterima'
                ? '<span class="text-green-600 text-xs">Sudah Diterima</span>'
                : '<span class="text-yellow-600 text-xs">Belum Diterima</span>';

            $toggleBtn = $locked ? '' : '
                    <button type="button"
                        onclick="toggleJenisTransaksiStatusJamaah(' . $departureJenisTransaksiId . ', ' . $item->id_jamaah . ', \'' . $item->status_terima . '\')"
                        class="text-blue-500 hover:text-blue-700 text-xs" title="Ubah Status">
                        <i class="fas fa-sync-alt"></i>
                    </button>';

            $checkbox = $locked ? '' : '<input type="checkbox"
                        class="jenis-transaksi-jamaah-checkbox w-4 h-4 text-yellow-500 border-gray-300 rounded focus:ring-yellow-500 flex-shrink-0"
                        value="' . $item->id_jamaah . '">';

            $html .= '
            <div class="flex items-center justify-between p-2 rounded-lg border ' . $statusClass . ' jenis-transaksi-jamaah-item"
                data-jamaah-id="' . $item->id_jamaah . '"
                data-departure-jenis-transaksi-id="' . $departureJenisTransaksiId . '">
                <div class="flex items-center gap-2 flex-1 min-w-0">
                    ' . $checkbox . '
                    ' . $statusIcon . '
                    <span class="text-sm font-medium text-gray-700 truncate">' . $item->jamaah->nama_lengkap . '</span>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    ' . $statusText . '
                    ' . $toggleBtn . '
                </div>
            </div>';
        }

        $html .= '
            </div>
        </div>';

        return response()->json([
            'html'                   => $html,
            'nama_jenis_transaksi'   => $departureJenisTransaksi->jenisTransaksi->nama,
            'departure_id'           => $departureId,
            'locked'                 => $locked,
        ]);
    }

    // ================================================================
    // UPDATE MASKAPAI, HOTEL, JAMAAH
    // ================================================================

    public function updateMaskapai(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $validated = $request->validate([
            'id_maskapai_domestik_berangkat'          => 'nullable|exists:maskapais,id_maskapai',
            'harga_maskapai_domestik_berangkat'       => 'nullable|integer|min:0',
            'id_maskapai_domestik_pulang'             => 'nullable|exists:maskapais,id_maskapai',
            'harga_maskapai_domestik_pulang'          => 'nullable|integer|min:0',
            'id_maskapai_internasional_berangkat'     => 'nullable|exists:maskapais,id_maskapai',
            'harga_maskapai_internasional_berangkat'  => 'nullable|integer|min:0',
            'id_maskapai_internasional_pulang'        => 'nullable|exists:maskapais,id_maskapai',
            'harga_maskapai_internasional_pulang'     => 'nullable|integer|min:0',
        ]);

        $departure = $this->service->updateMaskapai($id, $validated);

        return redirect()->route('transaksional.departure.show', $id)
            ->with('success', 'Data maskapai berhasil diperbarui!');
    }

    public function updateHotel(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $validated = $request->validate([
            'id_hotel_mekkah'  => 'nullable|exists:hotels,id_hotel',
            'id_hotel_madinah' => 'nullable|exists:hotels,id_hotel',
            'id_hotel_transit' => 'nullable|exists:hotels,id_hotel',
            'kamar_ids'        => 'nullable|array',
            'kamar_jumlah'     => 'nullable|array',
            'kamar_harga'      => 'nullable|array',
            'kamar_durasi'     => 'nullable|array',
            'kamar_catatan'    => 'nullable|array',
        ]);

        $departure = $this->service->updateHotel($id, $validated);

        return redirect()->route('transaksional.departure.show', $id)
            ->with('success', 'Data hotel berhasil diperbarui!');
    }

    public function updateJamaah(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $validated = $request->validate([
            'jamaah_ids'   => 'required|array|min:1',
            'jamaah_ids.*' => 'exists:jamaahs,id_jamaah',
        ]);

        try {
            $this->service->updateJamaah($id, $validated);

            return redirect()->route('transaksional.departure.show', $id)
                ->with('success', 'Daftar jamaah berhasil diperbarui!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // ================================================================
    // PERLENGKAPAN — CRUD & STATUS
    // ================================================================

    /**
     * ✅ TAMBAH perlengkapan ke departure.
     * FIX: validasi nama tabel 'perlengkapan' (bukan 'perlengkapans'/'perlengkaps').
     */
  public function updatePerlengkapan(Request $request, $id)
{
    $this->assertUnlocked($id);

    try {
        $validated = $request->validate([
            'id_perlengkapan'   => 'required|array|min:1',
            'id_perlengkapan.*' => 'exists:perlengkapans,id_perlengkapan', // ✅ FIX
            'jumlah_per_jamaah' => 'nullable|integer|min:1',
            'keterangan'        => 'nullable|string',
        ], [
            'id_perlengkapan.required'  => 'Pilih minimal satu perlengkapan.',
            'id_perlengkapan.*.exists'  => 'Perlengkapan tidak ditemukan di master.',
            'jumlah_per_jamaah.min'     => 'Jumlah per jamaah minimal 1.',
        ]);
    } catch (ValidationException $e) {
        return $this->respondError($request, 'Validasi gagal.', $e->errors());
    }

    try {
        $result = $this->service->addMultiplePerlengkapanToDeparture($id, $validated['id_perlengkapan'], [
            'jumlah_per_jamaah' => $validated['jumlah_per_jamaah'] ?? 1,
            'keterangan'        => $validated['keterangan'] ?? null,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $result['count'] . ' perlengkapan berhasil ditambahkan ke departure!',
                'count'   => $result['count'],
            ]);
        }

        return redirect()->route('transaksional.departure.show', $id)
            ->with('success', $result['count'] . ' perlengkapan berhasil ditambahkan ke departure!');

    } catch (\Throwable $e) {
        Log::error('[updatePerlengkapan] ' . $e->getMessage(), [
            'departure_id' => $id,
            'trace'        => $e->getTraceAsString(),
        ]);

        return $this->respondError($request, 'Gagal menambahkan perlengkapan: ' . $e->getMessage());
    }
}

    /**
     * ✅ HAPUS perlengkapan dari departure
     */
    public function removePerlengkapan($departureId, $departurePerlengkapanId)
    {
        $this->assertUnlocked($departureId);

        try {
            $this->service->removePerlengkapanFromDeparture($departureId, $departurePerlengkapanId);

            return redirect()->route('transaksional.departure.show', $departureId)
                ->with('success', 'Perlengkapan berhasil dihapus dari departure!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus perlengkapan: ' . $e->getMessage());
        }
    }

    /**
     * ✅ Toggle aktif/nonaktif perlengkapan
     */
    public function togglePerlengkapan($departureId, $departurePerlengkapanId)
    {
        $this->assertUnlocked($departureId);

        $departurePerlengkapan = $this->service->togglePerlengkapanStatus($departureId, $departurePerlengkapanId);
        $status = $departurePerlengkapan->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('transaksional.departure.show', $departureId)
            ->with('success', "Perlengkapan berhasil {$status}!");
    }

    /**
     * ✅ Update status terima per jamaah (non-AJAX)
     */
    public function updatePerlengkapanStatusJamaah(Request $request, $departurePerlengkapanId, $jamaahId)
    {
        $dp = DeparturePerlengkapan::find($departurePerlengkapanId);
        if ($dp) $this->assertUnlocked($dp->id_departure);

        $validated = $request->validate([
            'status_terima' => 'required|in:Belum Diterima,Sudah Diterima',
        ]);

        $this->service->updatePerlengkapanStatusJamaah(
            $departurePerlengkapanId,
            $jamaahId,
            $validated['status_terima']
        );

        return redirect()->back()
            ->with('success', 'Status penerimaan perlengkapan berhasil diperbarui!');
    }

    /**
     * ✅ Update status terima per jamaah (AJAX)
     */
    public function updatePerlengkapanStatusJamaahAjax(Request $request, $departurePerlengkapanId, $jamaahId)
    {
        $dp = DeparturePerlengkapan::find($departurePerlengkapanId);
        if ($dp) $this->assertUnlocked($dp->id_departure);

        $validated = $request->validate([
            'status_terima' => 'required|in:Belum Diterima,Sudah Diterima',
        ]);

        try {
            $this->service->updatePerlengkapanStatusJamaah(
                $departurePerlengkapanId,
                $jamaahId,
                $validated['status_terima']
            );

            return response()->json([
                'success' => true,
                'message' => 'Status berhasil diperbarui!',
                'status'  => $validated['status_terima'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * ✅ Bulk update status jamaah
     */
    public function bulkUpdatePerlengkapanStatusJamaah(Request $request, $departureId, $departurePerlengkapanId)
    {
        $this->assertUnlocked($departureId);

        $validated = $request->validate([
            'jamaah_ids'    => 'required|array|min:1',
            'jamaah_ids.*'  => 'exists:jamaahs,id_jamaah',
            'status_terima' => 'required|in:Belum Diterima,Sudah Diterima',
        ]);

        try {
            foreach ($validated['jamaah_ids'] as $jamaahId) {
                $this->service->updatePerlengkapanStatusJamaah(
                    $departurePerlengkapanId,
                    $jamaahId,
                    $validated['status_terima']
                );
            }

            return response()->json([
                'success' => true,
                'message' => count($validated['jamaah_ids']) . ' status jamaah berhasil diperbarui!',
                'count'   => count($validated['jamaah_ids']),
                'status'  => $validated['status_terima'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ================================================================
    // JENIS TRANSAKSI
    // ================================================================

    public function updateJenisTransaksi(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $validated = $request->validate([
            'id_jenis_transaksi'   => 'required|array|min:1',
            'id_jenis_transaksi.*' => 'exists:jenis_transaksis,id_jenis',
            'harga_total'          => 'nullable|array',
            'harga_total.*'        => 'nullable|numeric|min:0',
            'catatan'              => 'nullable|array',
            'catatan.*'            => 'nullable|string',
        ]);

        try {
            $jenisTransaksiData = [];
            foreach ($validated['id_jenis_transaksi'] as $jenisTransaksiId) {
                $jenisTransaksiData[] = [
                    'id_jenis_transaksi' => $jenisTransaksiId,
                    'harga_total'        => $validated['harga_total'][$jenisTransaksiId] ?? 0,
                    'catatan'            => $validated['catatan'][$jenisTransaksiId] ?? null,
                ];
            }

            $result = $this->service->addMultipleJenisTransaksiToDeparture($id, $jenisTransaksiData);

            return redirect()->route('transaksional.departure.show', $id)
                ->with('success', $result['count'] . ' jenis transaksi berhasil ditambahkan ke departure!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    public function removeJenisTransaksi($departureId, $jenisTransaksiId)
    {
        $this->assertUnlocked($departureId);

        $this->service->removeJenisTransaksiFromDeparture($departureId, $jenisTransaksiId);

        return redirect()->route('transaksional.departure.show', $departureId)
            ->with('success', 'Jenis transaksi berhasil dihapus!');
    }

    public function updateJenisTransaksiHarga(Request $request, $departureId, $jenisTransaksiId)
    {
        $this->assertUnlocked($departureId);

        $validated = $request->validate([
            'harga_total' => 'required|numeric|min:0',
        ]);

        $this->service->updateJenisTransaksiHarga($departureId, $jenisTransaksiId, $validated['harga_total']);

        return redirect()->route('transaksional.departure.show', $departureId)
            ->with('success', 'Harga total jenis transaksi berhasil diperbarui!');
    }

    public function updateJenisTransaksiStatusJamaah(Request $request, $departureJenisTransaksiId, $jamaahId)
    {
        $jt = DepartureJenisTransaksi::find($departureJenisTransaksiId);
        if ($jt) $this->assertUnlocked($jt->id_departure);

        $validated = $request->validate([
            'status_terima' => 'required|in:Belum Diterima,Sudah Diterima',
        ]);

        $this->service->updateJenisTransaksiStatusJamaah(
            $departureJenisTransaksiId,
            $jamaahId,
            $validated['status_terima']
        );

        return redirect()->back()
            ->with('success', 'Status penerimaan jenis transaksi berhasil diperbarui!');
    }

    public function updateJenisTransaksiStatusJamaahAjax(Request $request, $departureJenisTransaksiId, $jamaahId)
    {
        $jt = DepartureJenisTransaksi::find($departureJenisTransaksiId);
        if ($jt) $this->assertUnlocked($jt->id_departure);

        $validated = $request->validate([
            'status_terima' => 'required|in:Belum Diterima,Sudah Diterima',
        ]);

        try {
            $this->service->updateJenisTransaksiStatusJamaah(
                $departureJenisTransaksiId,
                $jamaahId,
                $validated['status_terima']
            );

            return response()->json([
                'success' => true,
                'message' => 'Status berhasil diperbarui!',
                'status'  => $validated['status_terima'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function bulkUpdateJenisTransaksiStatusJamaah(Request $request, $departureId, $departureJenisTransaksiId)
    {
        $this->assertUnlocked($departureId);

        $validated = $request->validate([
            'jamaah_ids'    => 'required|array|min:1',
            'jamaah_ids.*'  => 'exists:jamaahs,id_jamaah',
            'status_terima' => 'required|in:Belum Diterima,Sudah Diterima',
        ]);

        try {
            foreach ($validated['jamaah_ids'] as $jamaahId) {
                $this->service->updateJenisTransaksiStatusJamaah(
                    $departureJenisTransaksiId,
                    $jamaahId,
                    $validated['status_terima']
                );
            }

            return response()->json([
                'success' => true,
                'message' => count($validated['jamaah_ids']) . ' status jamaah berhasil diperbarui!',
                'count'   => count($validated['jamaah_ids']),
                'status'  => $validated['status_terima'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ================================================================
    // CATATAN, JAMAAH, STATUS
    // ================================================================

    public function updateCatatan(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $validated = $request->validate([
            'catatan' => 'nullable|string',
        ]);

        $departure = $this->service->updateCatatan($id, $validated);

        return redirect()->route('transaksional.departure.show', $id)
            ->with('success', 'Catatan berhasil diperbarui!');
    }

    public function addJamaah(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $validated = $request->validate([
            'id_jamaah' => 'required|exists:jamaahs,id_jamaah',
            'catatan'   => 'nullable|string',
        ]);

        try {
            $departure = $this->service->addJamaah($id, $validated['id_jamaah'], $validated['catatan'] ?? null);
            return redirect()->route('transaksional.departure.show', $id)
                ->with('success', 'Jamaah berhasil ditambahkan ke keberangkatan!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    public function removeJamaah($departureId, $jamaahId)
    {
        $this->assertUnlocked($departureId);

        $this->service->removeJamaah($departureId, $jamaahId);

        return redirect()->route('transaksional.departure.show', $departureId)
            ->with('success', 'Jamaah berhasil dihapus dari keberangkatan!');
    }

    public function updateStatus(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $validated = $request->validate([
            'id_status' => 'required|exists:status_keberangkatans,id_status',
        ]);

        $departure = $this->service->updateStatus($id, $validated['id_status']);

        return redirect()->route('transaksional.departure.show', $id)
            ->with('success', "Status berhasil diubah menjadi '{$departure->statusKeberangkatan->nama_status}'!");
    }

    public function recalculate($id)
    {
        $this->assertUnlocked($id);

        $departure = $this->service->getById($id);
        $departure->recalculate();

        return redirect()->route('transaksional.departure.show', $id)
            ->with('success', 'Perhitungan keuangan berhasil diperbarui!');
    }

    public function recalculateAll()
    {
        $this->service->recalculateAll();

        return redirect()->route('transaksional.departure.index')
            ->with('success', 'Semua perhitungan keuangan berhasil diperbarui! (Data yang sudah SELESAI tidak dihitung ulang)');
    }

    // ================================================================
    // PAKET TOUR HOTEL
    // ================================================================

    public function updatePaketTourHotel(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $validated = $request->validate([
            'id_paket_tour'                                => 'required|exists:paket_tours,id_paket_tour',
            'paket_tour_hotels'                            => 'nullable|array',
            'paket_tour_hotels.*.id_hotel'                 => 'nullable|exists:hotels,id_hotel',
            'paket_tour_hotels.*.tipe_kamar_ids'           => 'nullable|array',
            'paket_tour_hotels.*.tipe_kamar_ids.*'         => 'nullable|exists:kamars,id_kamar',
            'paket_tour_hotels.*.kamar_jumlah'             => 'nullable|array',
            'paket_tour_hotels.*.kamar_harga'              => 'nullable|array',
            'paket_tour_hotels.*.kamar_durasi'             => 'nullable|array',
            'paket_tour_hotels.*.kamar_catatan'            => 'nullable|array',
            'paket_tour_hotels.*.harga_per_malam'          => 'nullable|integer|min:0',
            'paket_tour_hotels.*.durasi_menginap'          => 'nullable|integer|min:1',
            'paket_tour_hotels.*.jumlah_kamar'             => 'nullable|integer|min:1',
            'paket_tour_hotels.*.tipe_kamar'               => 'nullable|string|max:100',
            'paket_tour_hotels.*.catatan'                  => 'nullable|string',
        ]);

        $departure = $this->service->updatePaketTourHotel($id, $validated);

        return redirect()->route('transaksional.departure.show', $id)
            ->with('success', 'Data hotel tour berhasil diperbarui!');
    }

    public function getPaketTourHotels($id)
    {
        $hotels = $this->service->getPaketTourHotelsByDeparture($id);
        return response()->json($hotels);
    }

    // ================================================================
    // PRINT MANIFEST & EXPORT
    // ================================================================

    public function printManifest($id)
    {
        $departure = $this->service->getById($id);

        $jamaahList = $departure->jamaahs()
            ->with(['keluarga', 'keberangkatan'])
            ->orderBy('is_kepala_keluarga', 'desc')
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        $groupedByKeluarga = $jamaahList->groupBy(function ($jamaah) {
            return $jamaah->id_keluarga ?? 'mandiri_' . $jamaah->id_jamaah;
        });

        $data = [
            'departure'          => $departure,
            'jamaahList'         => $jamaahList,
            'groupedByKeluarga'  => $groupedByKeluarga,
            'totalJamaah'        => $jamaahList->count(),
            'totalLakiLaki'      => $jamaahList->where('jenis_kelamin', 'L')->count(),
            'totalPerempuan'     => $jamaahList->where('jenis_kelamin', 'P')->count(),
            'tanggal_cetak'      => now()->format('d/m/Y H:i'),
            'dicetak_oleh'       => Auth::user()->name ?? 'System',
        ];

        $pdf = Pdf::loadView('departures.pdf-manifest', $data);
        $pdf->setPaper('A4', 'landscape');

        $pdf->setOptions([
            'defaultFont'          => 'sans-serif',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled'      => false,
            'isPhpEnabled'         => false,
            'chroot'               => public_path(),
        ]);

        return $pdf->download('Manifest_' . $departure->kode_keberangkatan . '_' . date('Ymd_His') . '.pdf');
    }

    public function exportExcelSikopat($id)
    {
        $departure = $this->service->getById($id);

        if (!$departure) {
            return redirect()->back()->with('error', 'Departure tidak ditemukan.');
        }

        $fileName = 'SIKOPAT_' . $departure->kode_keberangkatan . '_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new ManifestSikopatExport($departure), $fileName);
    }

    // ================================================================
    // PEMBAYARAN TAK TERDUGA
    // ================================================================

    public function storePembayaranTakTerduga(Request $request, $id)
    {
        $this->assertUnlocked($id);

        $jumlahRaw = preg_replace('/[^\d]/', '', $request->input('total_pembayaran'));
        $request->merge(['total_pembayaran' => (int) $jumlahRaw]);

        $validated = $request->validate([
            'nama_pembayaran'   => 'required|string|max:150',
            'total_pembayaran'  => 'required|integer|min:1',
            'keterangan'        => 'nullable|string',
        ]);

        try {
            $this->service->addPembayaranTakTerduga($id, $validated);

            return redirect()->route('transaksional.departure.show', $id)
                ->with('success', "Pembayaran tak terduga '{$validated['nama_pembayaran']}' berhasil ditambahkan! Total: Rp " . number_format($validated['total_pembayaran'], 0, ',', '.'));
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menambahkan pembayaran tak terduga: ' . $e->getMessage());
        }
    }

    public function updatePembayaranTakTerduga(Request $request, $departureId, $pembayaranId)
    {
        $this->assertUnlocked($departureId);

        $jumlahRaw = preg_replace('/[^\d]/', '', $request->input('total_pembayaran'));
        $request->merge(['total_pembayaran' => (int) $jumlahRaw]);

        $validated = $request->validate([
            'nama_pembayaran'   => 'required|string|max:150',
            'total_pembayaran'  => 'required|integer|min:1',
            'keterangan'        => 'nullable|string',
        ]);

        try {
            $this->service->updatePembayaranTakTerduga($departureId, $pembayaranId, $validated);

            return redirect()->route('transaksional.departure.show', $departureId)
                ->with('success', 'Pembayaran tak terduga berhasil diperbarui!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal memperbarui pembayaran tak terduga: ' . $e->getMessage());
        }
    }

    public function removePembayaranTakTerduga($departureId, $pembayaranId)
    {
        $this->assertUnlocked($departureId);

        try {
            $this->service->removePembayaranTakTerduga($departureId, $pembayaranId);

            return redirect()->route('transaksional.departure.show', $departureId)
                ->with('success', 'Pembayaran tak terduga berhasil dihapus!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus pembayaran tak terduga: ' . $e->getMessage());
        }
    }

    // ================================================================
    // SYNC JAMAAH CANDIDATES
    // ================================================================

    public function syncJamaahCandidates($id)
    {
        try {
            $result = $this->service->getSyncCandidates($id);

            return response()->json([
                'success'  => true,
                'eligible' => $result['eligible'],
                'excluded' => $result['excluded'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
