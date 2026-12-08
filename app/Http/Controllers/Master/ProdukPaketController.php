<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\KotaAsal;
use App\Models\PaketTour;
use App\Models\ProdukHargaBulanan;
use App\Models\ProdukKeberangkatan;
use App\Services\ProdukPaketService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProdukPaketController extends Controller
{
    protected $service;

    public function __construct(ProdukPaketService $service)
    {
        $this->service = $service;
    }

    // ============================================
    // HELPER
    // ============================================

    private function produkRules(): array
    {
        return [
            'nama_produk'       => 'required|string|max:100',
            'deskripsi'         => 'nullable|string',
            'include_tur'       => 'nullable|boolean',
            'paket_tour_id'     => 'nullable|exists:paket_tours,id_paket_tour',
            'durasi_perjalanan' => 'nullable|integer|min:0',
            'durasi_mekkah'     => 'nullable|integer|min:0',
            'durasi_madinah'    => 'nullable|integer|min:0',
            'kategori'          => 'nullable|string|max:50',
            'is_active'         => 'nullable|boolean',

            // Keberangkatan
            'keberangkatan'                          => 'required|array|min:1',
            'keberangkatan.*.id'                     => 'nullable|integer',
            'keberangkatan.*.bulan'                  => 'required|integer|between:1,12',
            'keberangkatan.*.tahun'                  => 'required|integer|min:2024',
            'keberangkatan.*.is_active'              => 'nullable|boolean',

            // Periode harga di dalam keberangkatan
            'keberangkatan.*.periodes'               => 'required|array|min:1',
            'keberangkatan.*.periodes.*.bulan'       => 'required|integer|between:1,12',
            'keberangkatan.*.periodes.*.tahun'       => 'required|integer|min:2024',

            // Kota asal di dalam periode harga
            'keberangkatan.*.periodes.*.kotas'                 => 'required|array|min:1',
            'keberangkatan.*.periodes.*.kotas.*.id'            => 'nullable|integer',
            'keberangkatan.*.periodes.*.kotas.*.kota_asal_id'  => 'required|exists:kota_asals,id_kota',
            'keberangkatan.*.periodes.*.kotas.*.harga'         => 'required|integer|min:0',
            'keberangkatan.*.periodes.*.kotas.*.kuota'         => 'nullable|integer|min:0',
            'keberangkatan.*.periodes.*.kotas.*.flyer'         => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'keberangkatan.*.periodes.*.kotas.*.is_active'     => 'nullable|boolean',
        ];
    }

    private function produkMessages(): array
    {
        return [
            'keberangkatan.required'                                => 'Minimal 1 bulan keberangkatan harus diisi.',
            'keberangkatan.*.bulan.required'                        => 'Bulan keberangkatan wajib dipilih.',
            'keberangkatan.*.tahun.required'                        => 'Tahun keberangkatan wajib dipilih.',

            'keberangkatan.*.periodes.required'                     => 'Setiap keberangkatan minimal punya 1 periode harga.',
            'keberangkatan.*.periodes.min'                          => 'Setiap keberangkatan minimal punya 1 periode harga.',
            'keberangkatan.*.periodes.*.bulan.required'             => 'Bulan harga wajib dipilih.',
            'keberangkatan.*.periodes.*.tahun.required'             => 'Tahun harga wajib dipilih.',

            'keberangkatan.*.periodes.*.kotas.required'             => 'Setiap periode harga minimal punya 1 kota asal.',
            'keberangkatan.*.periodes.*.kotas.min'                  => 'Setiap periode harga minimal punya 1 kota asal.',
            'keberangkatan.*.periodes.*.kotas.*.kota_asal_id.required' => 'Kota asal wajib dipilih.',
            'keberangkatan.*.periodes.*.kotas.*.kota_asal_id.exists'   => 'Kota asal tidak valid.',
            'keberangkatan.*.periodes.*.kotas.*.harga.required'     => 'Harga wajib diisi.',
            'keberangkatan.*.periodes.*.kotas.*.harga.integer'      => 'Harga harus berupa angka.',
            'keberangkatan.*.periodes.*.kotas.*.flyer.image'        => 'Flyer harus berupa gambar.',
            'keberangkatan.*.periodes.*.kotas.*.flyer.max'          => 'Ukuran flyer maksimal 2MB.',
        ];
    }

    private function ensureNoDuplicates(array $keberangkatan): void
    {
        $periodeKeb = [];
        $kombinasiHarga = [];

        foreach ($keberangkatan as $k) {
            $labelKeb = Carbon::create(2000, (int) $k['bulan'], 1)->translatedFormat('F') . ' ' . $k['tahun'];
            $keyKeb   = $k['tahun'] . '-' . $k['bulan'];

            if (isset($periodeKeb[$keyKeb])) {
                throw ValidationException::withMessages([
                    'keberangkatan' => "Bulan keberangkatan {$labelKeb} diinput lebih dari sekali.",
                ]);
            }
            $periodeKeb[$keyKeb] = true;

            foreach (($k['periodes'] ?? []) as $p) {
                foreach (($p['kotas'] ?? []) as $h) {
                    $key = $h['kota_asal_id'] . '|' . $p['bulan'] . '|' . $p['tahun'];

                    if (isset($kombinasiHarga[$key])) {
                        $nama = KotaAsal::where('id_kota', $h['kota_asal_id'])->value('nama_kota') ?? $h['kota_asal_id'];
                        $label = Carbon::create(2000, (int) $p['bulan'], 1)->translatedFormat('F') . ' ' . $p['tahun'];
                        throw ValidationException::withMessages([
                            'keberangkatan' => "Harga kota {$nama} untuk periode {$label} diinput lebih dari sekali pada keberangkatan {$labelKeb}.",
                        ]);
                    }
                    $kombinasiHarga[$key] = true;
                }
            }
        }
    }

    private function kotaAsals()
    {
        return KotaAsal::orderBy('nama_kota')->get();
    }

    // ============================================
    // CRUD PRODUK
    // ============================================

  public function index(Request $request)
{
    // 1. Whitelist filter
    $filters = $request->only(['search', 'kategori', 'bulan_keberangkatan', 'tahun_keberangkatan', 'include_tur']);
    $data = $this->service->getAll($filters);

    // 2. Opsi dropdown kategori
    $kategoriList = $this->service->getKategoriList();

    // 3. Opsi dropdown include_tur
    $includeTurList = [
        ''  => 'Semua Tipe',
        '1' => 'Dengan Tur',
        '0' => 'Tanpa Tur',
    ];

    // 4. Handle AJAX (partial table)
    if ($request->ajax()) {
        return view('produk-pakets.table', compact('data', 'kategoriList', 'includeTurList'));
    }

    return view('produk-pakets.index', compact('data', 'kategoriList', 'includeTurList'));
}

    public function create()
    {
        $paketTours = PaketTour::orderBy('kota_tujuan')->get();
        $kotaAsals  = $this->kotaAsals();

        return view('produk-pakets.create', compact('paketTours', 'kotaAsals'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->produkRules(), $this->produkMessages());
        $this->ensureNoDuplicates($validated['keberangkatan']);

        $validated['include_tur'] = $request->boolean('include_tur', false);
        $validated['is_active']   = $request->boolean('is_active', true);

        if (!$validated['include_tur']) {
            $validated['paket_tour_id'] = null;
        }

        $produk = $this->service->create($validated);

        return redirect()->route('master.produk.index')
            ->with('success', "Produk paket '{$produk->nama_produk}' berhasil ditambahkan!");
    }

    public function show($id)
    {
        $produk    = $this->service->getByIdWithRelations($id);
        $kotaAsals = $this->kotaAsals();

        return view('produk-pakets.show', compact('produk', 'kotaAsals'));
    }

    public function edit($id)
    {
        $produk     = $this->service->getByIdWithRelations($id);
        $paketTours = PaketTour::orderBy('kota_tujuan')->get();
        $kotaAsals  = $this->kotaAsals();

        return view('produk-pakets.edit', compact('produk', 'paketTours', 'kotaAsals'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate($this->produkRules(), $this->produkMessages());
        $this->ensureNoDuplicates($validated['keberangkatan']);

        $validated['include_tur'] = $request->boolean('include_tur', false);
        $validated['is_active']   = $request->boolean('is_active', true);

        if (!$validated['include_tur']) {
            $validated['paket_tour_id'] = null;
        }

        $produk = $this->service->update($id, $validated);

        return redirect()->route('master.produk.index')
            ->with('success', "Produk paket '{$produk->nama_produk}' berhasil diperbarui!");
    }

    public function destroy($id)
    {
        $nama = $this->service->delete($id);

        return redirect()->route('master.produk.index')
            ->with('success', "Produk paket '{$nama}' berhasil dihapus!");
    }

    public function toggleStatus($id)
    {
        try {
            $result = $this->service->toggleStatus($id);

            return redirect()->back()
                ->with('success', "Produk paket '{$result['nama']}' berhasil {$result['status']}!");
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal mengubah status produk: ' . $e->getMessage());
        }
    }

    public function getPaketTourInfo($id)
    {
        $paketTour = PaketTour::with('hotels')->find($id);
        if (!$paketTour) {
            return response()->json(['error' => 'Paket tour tidak ditemukan'], 404);
        }

        return response()->json([
            'durasi_hari'       => $paketTour->durasi_hari ?? 0,
            'kota_tujuan'       => $paketTour->kota_tujuan,
            'negara'            => $paketTour->negara,
            'deskripsi'         => $paketTour->deskripsi,
            'total_harga_hotel' => $paketTour->total_harga_hotel_formatted ?? 'Rp 0',
        ]);
    }

    // ============================================
    // ENDPOINT JSON
    // ============================================

    public function getKeberangkatanByProduk($produkId)
    {
        $data = ProdukKeberangkatan::where('produk_paket_id', $produkId)
            ->where('is_active', true)
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get()
            ->map(fn($k) => [
                'id'    => $k->id,
                'bulan' => $k->bulan,
                'tahun' => $k->tahun,
                'label' => $k->bulan_formatted . ' ' . $k->tahun,
            ])
            ->values();

        return response()->json($data);
    }

    public function getHargaByKeberangkatan(Request $request, $keberangkatanId)
    {
        $keberangkatan = ProdukKeberangkatan::findOrFail($keberangkatanId);

        $query = ProdukHargaBulanan::with('kotaAsal')
            ->where('keberangkatan_id', $keberangkatan->id)
            ->where('is_active', true);

        if ($request->filled('kota_asal_id')) {
            $query->where('kota_asal_id', $request->kota_asal_id);
        }

        if ($request->filled('bulan_harga')) {
            $query->where('bulan', $request->bulan_harga);
        }

        if ($request->filled('tahun_harga')) {
            $query->where('tahun', $request->tahun_harga);
        }

        $harga = $query->get()
            ->sortBy([['tahun', 'asc'], ['bulan', 'asc'], ['kota_asal_id', 'asc']])
            ->map(fn($h) => [
                'id'              => $h->id,
                'kota_asal_id'    => $h->kota_asal_id,
                'kota'            => $h->kotaAsal->nama_kota ?? '-',
                'bulan'           => $h->bulan,
                'tahun'           => $h->tahun,
                'periode'         => $h->periode_formatted,
                'harga'           => (int) $h->harga,
                'harga_formatted' => 'Rp ' . number_format($h->harga, 0, ',', '.'),
                'kuota'           => (int) $h->kuota,
                'flyer_url'       => $h->flyer_url,
            ])
            ->values();

        return response()->json([
            'keberangkatan' => [
                'id'    => $keberangkatan->id,
                'label' => $keberangkatan->bulan_formatted . ' ' . $keberangkatan->tahun,
            ],
            'harga' => $harga,
        ]);
    }

    // ============================================
    // HARGA BULANAN (detail page)
    // ============================================

    public function storeHargaBulanan(Request $request, $keberangkatanId)
    {
        $request->validate([
            'kota_asal_id' => 'required|exists:kota_asals,id_kota',
            'bulan'        => 'required|integer|between:1,12',
            'tahun'        => 'required|integer|min:2024',
            'harga'        => 'required|integer|min:0',
            'kuota'        => 'nullable|integer|min:0',
            'flyer'        => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_active'    => 'nullable|boolean',
        ]);

        $keberangkatan = ProdukKeberangkatan::findOrFail($keberangkatanId);

        $exists = ProdukHargaBulanan::where('keberangkatan_id', $keberangkatan->id)
            ->where('kota_asal_id', $request->kota_asal_id)
            ->where('bulan', $request->bulan)
            ->where('tahun', $request->tahun)
            ->exists();

        if ($exists) {
            return redirect()->back()
                ->with('error', 'Harga untuk kota & periode tersebut sudah ada di keberangkatan ini!');
        }

        $data = [
            'produk_paket_id'  => $keberangkatan->produk_paket_id,
            'keberangkatan_id' => $keberangkatan->id,
            'kota_asal_id'     => $request->kota_asal_id,
            'bulan'            => $request->bulan,
            'tahun'            => $request->tahun,
            'harga'            => $request->harga,
            'kuota'            => $request->kuota ?? 0,
            'is_active'        => $request->boolean('is_active', true),
        ];

        if ($request->hasFile('flyer')) {
            $data['flyer'] = $this->service->storeFlyer($request->file('flyer'));
        }

        $harga = ProdukHargaBulanan::create($data);

        return redirect()->back()
            ->with('success', 'Harga kota ' . ($harga->kotaAsal->nama_kota ?? '-') . ' untuk ' . $harga->periode_formatted . ' berhasil ditambahkan!');
    }

    public function updateHargaBulanan(Request $request, $hargaId)
    {
        $request->validate([
            'kota_asal_id' => 'required|exists:kota_asals,id_kota',
            'bulan'        => 'required|integer|between:1,12',
            'tahun'        => 'required|integer|min:2024',
            'harga'        => 'required|integer|min:0',
            'kuota'        => 'nullable|integer|min:0',
            'flyer'        => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_active'    => 'nullable|boolean',
        ]);

        $harga = ProdukHargaBulanan::findOrFail($hargaId);

        $exists = ProdukHargaBulanan::where('keberangkatan_id', $harga->keberangkatan_id)
            ->where('kota_asal_id', $request->kota_asal_id)
            ->where('bulan', $request->bulan)
            ->where('tahun', $request->tahun)
            ->where('id', '!=', $hargaId)
            ->exists();

        if ($exists) {
            return redirect()->back()
                ->with('error', 'Harga untuk kota & periode tersebut sudah ada di keberangkatan ini!');
        }

        $data = [
            'kota_asal_id' => $request->kota_asal_id,
            'bulan'        => $request->bulan,
            'tahun'        => $request->tahun,
            'harga'        => $request->harga,
            'kuota'        => $request->kuota ?? 0,
            'is_active'    => $request->boolean('is_active', true),
        ];

        if ($request->hasFile('flyer')) {
            $this->service->deleteFlyer($harga->flyer);
            $data['flyer'] = $this->service->storeFlyer($request->file('flyer'));
        }

        $harga->update($data);

        return redirect()->back()
            ->with('success', 'Harga kota ' . ($harga->kotaAsal->nama_kota ?? '-') . ' periode ' . $harga->periode_formatted . ' berhasil diperbarui!');
    }

    public function destroyHargaBulanan($hargaId)
    {
        $harga = ProdukHargaBulanan::findOrFail($hargaId);

        $jumlah = ProdukHargaBulanan::where('keberangkatan_id', $harga->keberangkatan_id)->count();
        if ($jumlah <= 1) {
            return redirect()->back()
                ->with('error', 'Tidak dapat menghapus harga terakhir! Setiap keberangkatan minimal punya 1 harga.');
        }

        $label = ($harga->kotaAsal->nama_kota ?? '-') . ' - ' . $harga->periode_formatted;

        $this->service->deleteFlyer($harga->flyer);
        $harga->delete();

        return redirect()->back()
            ->with('success', "Harga {$label} berhasil dihapus!");
    }

    public function toggleHargaBulanan($hargaId)
    {
        try {
            $harga = ProdukHargaBulanan::findOrFail($hargaId);
            $harga->is_active = !$harga->is_active;
            $harga->save();

            $status = $harga->is_active ? 'diaktifkan' : 'dinonaktifkan';
            $label  = ($harga->kotaAsal->nama_kota ?? '-') . ' - ' . $harga->periode_formatted;

            return response()->json([
                'success'   => true,
                'message'   => "Harga {$label} berhasil {$status}!",
                'is_active' => $harga->is_active,
                'badge'     => $harga->is_active
                    ? '<span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">Aktif</span>'
                    : '<span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500">Nonaktif</span>',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah status: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // KEBERANGKATAN (detail page)
    // ============================================

    public function storeKeberangkatan(Request $request, $produkId)
    {
        $request->validate([
            'bulan'     => 'required|integer|between:1,12',
            'tahun'     => 'required|integer|min:2024',
            'is_active' => 'nullable|boolean',
        ]);

        $this->service->getById($produkId);

        $exists = ProdukKeberangkatan::where('produk_paket_id', $produkId)
            ->where('bulan', $request->bulan)
            ->where('tahun', $request->tahun)
            ->exists();

        if ($exists) {
            return redirect()->back()
                ->with('error', 'Bulan keberangkatan ' . $request->bulan . '/' . $request->tahun . ' sudah ada!');
        }

        $keberangkatan = ProdukKeberangkatan::create([
            'produk_paket_id' => $produkId,
            'bulan'           => $request->bulan,
            'tahun'           => $request->tahun,
            'is_active'       => $request->boolean('is_active', true),
        ]);

        return redirect()->back()
            ->with('success', 'Bulan keberangkatan ' . $keberangkatan->keberangkatan_formatted . ' berhasil ditambahkan! Silakan tambahkan harga per kota asal.');
    }

    public function destroyKeberangkatan($keberangkatanId)
    {
        $keberangkatan = ProdukKeberangkatan::with('hargas')->findOrFail($keberangkatanId);
        $produk = $keberangkatan->produkPaket;

        if ($produk->keberangkatan()->count() <= 1) {
            return redirect()->back()
                ->with('error', 'Tidak dapat menghapus data terakhir! Minimal 1 data keberangkatan.');
        }

        $label = $keberangkatan->keberangkatan_formatted;

        foreach ($keberangkatan->hargas as $harga) {
            $this->service->deleteFlyer($harga->flyer);
        }
        $keberangkatan->hargas()->delete();
        $keberangkatan->delete();

        return redirect()->back()
            ->with('success', "Bulan keberangkatan {$label} beserta harganya berhasil dihapus!");
    }

    public function toggleKeberangkatan($keberangkatanId)
    {
        try {
            $keberangkatan = ProdukKeberangkatan::findOrFail($keberangkatanId);
            $keberangkatan->is_active = !$keberangkatan->is_active;
            $keberangkatan->save();

            $status = $keberangkatan->is_active ? 'diaktifkan' : 'dinonaktifkan';
            $label  = $keberangkatan->keberangkatan_formatted;

            return response()->json([
                'success'   => true,
                'message'   => "Bulan keberangkatan {$label} berhasil {$status}!",
                'is_active' => $keberangkatan->is_active,
                'badge'     => $keberangkatan->is_active
                    ? '<span class="px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-700">Aktif</span>'
                    : '<span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500">Nonaktif</span>',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah status: ' . $e->getMessage(),
            ], 500);
        }
    }
}
