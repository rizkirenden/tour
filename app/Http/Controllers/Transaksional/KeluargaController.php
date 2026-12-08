<?php
// app/Http/Controllers/Transaksional/KeluargaController.php

namespace App\Http\Controllers\Transaksional;

use App\Http\Controllers\Controller;
use App\Services\KeluargaService;
use App\Models\Agent;
use App\Models\Keluarga;
use App\Models\MetodePembayaran;
use App\Models\JenisPembayaran;
use App\Models\TransaksiPembayaran;
use App\Models\Diskon;
use App\Models\Hotel;
use App\Models\Kamar;
use App\Models\KotaAsal;
use App\Models\ProdukPaket;
use App\Models\ProdukHargaBulanan;
use App\Models\ProdukKeberangkatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KeluargaController extends Controller
{
    protected $service;

    public function __construct(KeluargaService $service)
    {
        $this->service = $service;
    }

   public function index(Request $request)
{
    // 1. Whitelist filter
    $filters = $request->only([
        'search', 'status_pembayaran', 'produk_paket', 'agent',
        'bulan_keberangkatan', 'tahun_keberangkatan',
        'jumlah_jamaah', 'has_kelebihan',
    ]);
    $data = $this->service->getAll($filters);

    // 2. Opsi dropdown
    $filterOptions = $this->service->getFilterOptions();

    // 3. Handle AJAX (partial table)
    if ($request->ajax()) {
        return view('keluargas.table', compact('data', 'filterOptions'));
    }

    return view('keluargas.index', compact('data', 'filterOptions'));
}

    // ==========================================
    // HELPER FORM (dipakai create & edit)
    // ==========================================
    private function rules(bool $isUpdate = false): array
    {
        $rules = [
            'nama_keluarga' => 'required|string|max:100',
            'produk_paket'  => 'required|string|max:100|exists:produk_pakets,nama_produk',
            'id_diskon'     => 'nullable|exists:diskons,id_diskon',
            'agent'         => 'nullable|string|max:100',
            'fee_agent'     => 'nullable|integer|min:0',
            'keterangan_diskon' => 'nullable|string',
            'catatan_tambahan'  => 'nullable|string',

            'bulan_keberangkatan'     => 'nullable|integer|min:1|max:12',
            'tahun_keberangkatan'     => 'nullable|integer|min:2000|max:' . (date('Y') + 10),
            'bulan_harga'             => 'nullable|integer|min:1|max:12',
            'tahun_harga'             => 'nullable|integer|min:2000|max:' . (date('Y') + 10),
            'id_produk_keberangkatan' => 'nullable|exists:produk_keberangkatans,id',
            'id_produk_harga_bulanan' => 'nullable|exists:produk_harga_bulanan,id',

            'upgrade_hotels' => 'nullable|array',
            'upgrade_hotels.*.id_hotel' => 'required_with:upgrade_hotels|exists:hotels,id_hotel',
            'upgrade_hotels.*.id_kamar' => 'nullable|exists:kamars,id_kamar',
            'upgrade_hotels.*.tipe_kamar' => 'nullable|string|max:100',
            'upgrade_hotels.*.jumlah_pax' => 'nullable|integer|min:1',
            'upgrade_hotels.*.harga_per_pax' => 'nullable|integer|min:0',
            'upgrade_hotels.*.catatan' => 'nullable|string',

            'jamaahs' => 'required|array|min:1',
            'jamaahs.*.nama_lengkap' => 'required|string|max:100',
            'jamaahs.*.nik' => 'nullable|string|max:20',
            'jamaahs.*.nama_ayah' => 'nullable|string|max:100',
            'jamaahs.*.pekerjaan' => 'nullable|string|max:100',
            'jamaahs.*.wa' => 'nullable|string|max:20',
            'jamaahs.*.jenis_kelamin' => 'nullable|in:L,P',
            'jamaahs.*.status_kawin' => 'nullable|in:Belum Kawin,Kawin,Cerai Hidup,Cerai Mati',
            'jamaahs.*.tempat_lahir' => 'nullable|string|max:100',
            'jamaahs.*.tanggal_lahir' => 'nullable|date',
            'jamaahs.*.alamat' => 'nullable|string',
            'jamaahs.*.provinsi' => 'nullable|string|max:100',
            'jamaahs.*.kota_kabupaten' => 'nullable|string|max:100',
            'jamaahs.*.kecamatan' => 'nullable|string|max:100',
            'jamaahs.*.kelurahan' => 'nullable|string|max:100',
            'jamaahs.*.kota_asal' => 'nullable|integer|exists:kota_asals,id_kota',
            'jamaahs.*.nomor_paspor' => 'nullable|string|max:20',
            'jamaahs.*.paspor_terbit' => 'nullable|date',
            'jamaahs.*.paspor_expired' => 'nullable|date',
            'jamaahs.*.paspor_diterbitkan_di' => 'nullable|string|max:100',
            'jamaahs.*.hubungan_keluarga' => 'nullable|string|max:30',
            'jamaahs.*.is_kepala_keluarga' => 'nullable|boolean',
            'jamaahs.*.is_pembuatan_passport' => 'nullable|boolean',
            'jamaahs.*.pendampingan_fee' => 'nullable|integer|min:0',
            'jamaahs.*.pendampingan_fee_petugas' => 'nullable|integer|min:0',
            'jamaahs.*.file_ktp_kk' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'jamaahs.*.file_vaksin' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'jamaahs.*.file_visa' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'jamaahs.*.file_paspor' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'jamaahs.*.upgrade_hotels' => 'nullable|array',
            'jamaahs.*.upgrade_hotels.*.id_hotel' => 'nullable|exists:hotels,id_hotel',
            'jamaahs.*.upgrade_hotels.*.id_kamar' => 'nullable|exists:kamars,id_kamar',
            'jamaahs.*.upgrade_hotels.*.tipe_kamar' => 'nullable|string|max:100',
            'jamaahs.*.upgrade_hotels.*.jumlah_pax' => 'nullable|integer|min:1',
            'jamaahs.*.upgrade_hotels.*.harga_per_pax' => 'nullable|integer|min:0',

            'jamaahs.*.harga'                   => 'nullable|integer|min:0',
            'jamaahs.*.id_produk_harga_bulanan' => 'nullable|exists:produk_harga_bulanan,id',
            'jamaahs.*.id_produk_keberangkatan' => 'nullable|exists:produk_keberangkatans,id',
            'jamaahs.*.id_keberangkatan'        => 'nullable|exists:produk_keberangkatans,id',
            'jamaahs.*.bulan_harga'             => 'nullable|integer|min:1|max:12',
            'jamaahs.*.tahun_harga'             => 'nullable|integer|min:2000',
        ];

        if ($isUpdate) {
            $rules['jamaahs.*.id_jamaah'] = 'nullable|integer|exists:jamaahs,id_jamaah';
        }

        return $rules;
    }

    private function formOptions(): array
    {
        return [
            'produkPakets' => ProdukPaket::query()
                ->where('is_active', true)
                ->orderBy('nama_produk')
                ->get(['id_produk', 'nama_produk', 'durasi_hari', 'kategori']),
            'diskons'      => Diskon::orderBy('nama_diskon')->get(),
            'hotelOptions' => Hotel::orderBy('kota')->orderBy('nama_hotel')->get(),
            'agents'       => Agent::orderBy('name')->get(),
            'hubunganOptions' => [
                'Kepala Keluarga', 'Istri', 'Suami', 'Anak', 'Ayah', 'Ibu',
                'Kakak', 'Adik', 'Saudara', 'Kakek', 'Nenek', 'Lainnya',
            ],
        ];
    }

    private function formData(?Keluarga $keluarga): array
    {
        $data = [
            'prefill' => [
                'produk' => null, 'keberangkatan' => null,
                'bulan_harga' => null, 'tahun_harga' => null,
            ],
            'jamaahs' => [],
            'upgradeKeluarga' => [],
        ];
        if (!$keluarga) {
            return $data;
        }

        $mapUp = fn($u) => [
            'id_hotel'      => $u->id_hotel,
            'id_kamar'      => $u->id_kamar,
            'tipe_kamar'    => $u->tipe_kamar,
            'harga_per_pax' => (int) $u->harga_per_pax,
            'jumlah_pax'    => (int) $u->jumlah_pax,
        ];
        $date = fn($v) => $v ? \Carbon\Carbon::parse($v)->format('Y-m-d') : null;
        $url  = fn($p) => $p ? asset('storage/' . $p) : null;

        $kepala = $keluarga->jamaahs->sortByDesc('is_kepala_keluarga')->first();
        $keb    = $kepala ? $kepala->keberangkatan->first() : null;

        $data['prefill'] = [
            'produk'        => $keluarga->produk_paket,
            'keberangkatan' => $keluarga->id_produk_keberangkatan ?: ($keb->id ?? null),
            'bulan_harga'   => $keluarga->bulan_harga ?: ($keb->pivot->bulan_harga ?? null),
            'tahun_harga'   => $keluarga->tahun_harga ?: ($keb->pivot->tahun_harga ?? null),
        ];

        $data['upgradeKeluarga'] = $keluarga->upgradeHotels->map($mapUp)->values()->all();

        $data['jamaahs'] = $keluarga->jamaahs->map(function ($j) use ($mapUp, $date, $url) {
            return [
                'id_jamaah' => $j->id_jamaah,
                'nama_lengkap' => $j->nama_lengkap,
                'nik' => $j->nik,
                'nama_ayah' => $j->nama_ayah,
                'pekerjaan' => $j->pekerjaan,
                'jenis_kelamin' => $j->jenis_kelamin,
                'status_kawin' => $j->status_kawin,
                'wa' => $j->wa,
                'tempat_lahir' => $j->tempat_lahir,
                'tanggal_lahir' => $date($j->tanggal_lahir),
                'hubungan_keluarga' => $j->hubungan_keluarga,
                'is_kepala_keluarga' => (bool) $j->is_kepala_keluarga,
                'alamat' => $j->alamat,
                'provinsi' => $j->provinsi,
                'kota_kabupaten' => $j->kota_kabupaten,
                'kecamatan' => $j->kecamatan,
                'kelurahan' => $j->kelurahan,
                'kota_asal' => $j->kota_asal,
                'pulau' => $j->pulau,
                'bandara_keberangkatan' => $j->bandara_keberangkatan,
                'nomor_paspor' => $j->nomor_paspor,
                'paspor_terbit' => $date($j->paspor_terbit),
                'paspor_expired' => $date($j->paspor_expired),
                'paspor_diterbitkan_di' => $j->paspor_diterbitkan_di,
                'is_pembuatan_passport' => (bool) $j->is_pembuatan_passport,
                'pendampingan_fee' => (int) $j->pendampingan_fee,
                'pendampingan_fee_petugas' => (int) $j->pendampingan_fee_petugas,
                'file_ktp_kk_url' => $url($j->file_ktp_kk),
                'file_vaksin_url' => $url($j->file_vaksin),
                'file_visa_url'   => $url($j->file_visa),
                'file_paspor_url' => $url($j->file_paspor),
                'upgrade_hotels'  => $j->upgradeHotels->map($mapUp)->values()->all(),
            ];
        })->values()->all();

        return $data;
    }

    // ==========================================
    // CREATE / EDIT
    // ==========================================
    public function create()
    {
        return view('keluargas.create', array_merge($this->formOptions(), [
            'keluarga' => null,
            'formData' => $this->formData(null),
        ]));
    }

    public function edit($id)
    {
        $keluarga = $this->service->getById($id);

        return view('keluargas.edit', array_merge($this->formOptions(), [
            'keluarga' => $keluarga,
            'formData' => $this->formData($keluarga),
        ]));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(false), [
            'jamaahs.required' => 'Minimal 1 jamaah harus diisi.',
        ]);

        $validated['fee_agent'] = (int) ($validated['fee_agent'] ?? 0);

        foreach ($validated['jamaahs'] as $index => $jamaahData) {
            foreach (['file_ktp_kk', 'file_vaksin', 'file_visa', 'file_paspor'] as $field) {
                if ($request->hasFile("jamaahs.{$index}.{$field}")) {
                    $file = $request->file("jamaahs.{$index}.{$field}");
                    $filename = time() . '_' . $index . '_' . str_replace('file_', '', $field)
                        . '.' . $file->getClientOriginalExtension();
                    $validated['jamaahs'][$index][$field] = $file->storeAs('jamaah/dokumen', $filename, 'public');
                } else {
                    unset($validated['jamaahs'][$index][$field]);
                }
            }
        }

        try {
            $keluarga = $this->service->create($validated);
            return redirect()->route('keluargas.index')
                ->with('success', "Keluarga '{$keluarga->nama_keluarga}' berhasil ditambahkan!");
        } catch (\Exception $e) {
            foreach ($validated['jamaahs'] as $jamaahData) {
                foreach (['file_ktp_kk', 'file_vaksin', 'file_visa', 'file_paspor'] as $field) {
                    if (!empty($jamaahData[$field]) && Storage::disk('public')->exists($jamaahData[$field])) {
                        Storage::disk('public')->delete($jamaahData[$field]);
                    }
                }
            }
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show($id)
    {
        $keluarga = Keluarga::with([
            'jamaahs.keberangkatan',
            'jamaahs.upgradeHotels.hotel',
            'upgradeHotels.hotel',
        ])->findOrFail($id);

        // ✅ FIX: filter lewat id_jamaah
        $idJamaahs = $keluarga->jamaahs->pluck('id_jamaah')->toArray();

        $transaksis = TransaksiPembayaran::with([
                'jamaah',
                'metodePembayaran',
                'jenisPembayaran',
                'jenisTransaksi',
            ])
            ->whereIn('id_jamaah', $idJamaahs)
            ->orderBy('tanggal_transaksi', 'desc')
            ->orderBy('id_transaksi', 'desc')
            ->get();

        return view('keluargas.show', compact('keluarga', 'transaksis'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate($this->rules(true));
        $validated['fee_agent'] = (int) ($validated['fee_agent'] ?? 0);

        foreach ($validated['jamaahs'] as $index => $jamaahData) {
            foreach (['file_ktp_kk', 'file_vaksin', 'file_visa', 'file_paspor'] as $field) {
                if ($request->hasFile("jamaahs.{$index}.{$field}")) {
                    if (!empty($jamaahData['id_jamaah'])) {
                        $old = \App\Models\Jamaah::find($jamaahData['id_jamaah']);
                        if ($old && $old->$field && Storage::disk('public')->exists($old->$field)) {
                            Storage::disk('public')->delete($old->$field);
                        }
                    }
                    $file = $request->file("jamaahs.{$index}.{$field}");
                    $filename = time() . '_' . $index . '_' . str_replace('file_', '', $field)
                        . '.' . $file->getClientOriginalExtension();
                    $validated['jamaahs'][$index][$field] = $file->storeAs('jamaah/dokumen', $filename, 'public');
                } else {
                    unset($validated['jamaahs'][$index][$field]);
                }
            }
        }

        try {
            $keluarga = $this->service->update($id, $validated);
            return redirect()->route('keluargas.index')
                ->with('success', "Keluarga '{$keluarga->nama_keluarga}' berhasil diperbarui!");
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $keluarga = $this->service->getById($id);

        foreach ($keluarga->jamaahs as $jamaah) {
            foreach (['file_ktp_kk', 'file_vaksin', 'file_visa', 'file_paspor'] as $field) {
                if ($jamaah->$field && Storage::disk('public')->exists($jamaah->$field)) {
                    Storage::disk('public')->delete($jamaah->$field);
                }
            }
        }

        $nama = $this->service->delete($id);
        return redirect()->route('keluargas.index')
            ->with('success', "Keluarga '{$nama}' berhasil dihapus!");
    }

    // ==========================================
    // PEMBAYARAN
    // ==========================================
    public function pembayaran($id)
    {
        $keluarga = $this->service->getById($id);

        $metodePembayarans = MetodePembayaran::active()->get();

        $jenisPembayarans = JenisPembayaran::query()
            ->where(function ($q) {
                $q->where('nama', 'not like', '%refund%')
                  ->where('nama', 'not like', '%pengembalian%');
            })
            ->orderBy('nama', 'asc')
            ->get();

        $idJamaahs = $keluarga->jamaahs->pluck('id_jamaah')->toArray();

        $transaksis = TransaksiPembayaran::with([
                'jamaah',
                'metodePembayaran',
                'jenisPembayaran',
                'jenisTransaksi',
            ])
            ->whereIn('id_jamaah', $idJamaahs)
            ->orderBy('created_at', 'asc')
            ->get();

        return view('keluargas.pembayaran', compact(
            'keluarga', 'metodePembayarans', 'jenisPembayarans', 'transaksis'
        ));
    }

    /**
     * GET  → tampilkan form pembayaran
     * POST → proses simpan pembayaran (delegasi ke prosesPembayaran)
     */
    public function bayar(Request $request, $id)
    {
        // ============================================
        // JIKA POST → PROSES SIMPAN PEMBAYARAN
        // ============================================
        if ($request->isMethod('post')) {
            return $this->prosesPembayaran($request, $id);
        }

        // ============================================
        // JIKA GET → TAMPILKAN FORM
        // ============================================
        $keluarga = Keluarga::with([
            'jamaahs.keberangkatan',
            'jamaahs.upgradeHotels.hotel',
            'upgradeHotels.hotel',
        ])->findOrFail($id);

        $idJamaahs = $keluarga->jamaahs->pluck('id_jamaah')->toArray();

        $transaksis = TransaksiPembayaran::with([
                'jamaah',
                'metodePembayaran',
                'jenisPembayaran',
                'jenisTransaksi',
            ])
            ->whereIn('id_jamaah', $idJamaahs)
            ->orderBy('created_at', 'asc')
            ->get();

        $metodePembayarans = MetodePembayaran::orderBy('jenis_pembayaran')
            ->orderBy('nama_bank')
            ->get();

        $jenisPembayarans = JenisPembayaran::orderBy('nama')->get();

        return view('keluargas.pembayaran', compact(
            'keluarga',
            'transaksis',
            'metodePembayarans',
            'jenisPembayarans'
        ));
    }

    /**
     * Proses simpan pembayaran keluarga / kelompok.
     * Pembayaran dialokasikan proporsional ke tiap jamaah berdasarkan sisa tagihan.
     */
    public function prosesPembayaran(Request $request, $id)
    {
        // Bersihkan format Rupiah dari input jumlah_bayar
        $jumlahRaw = preg_replace('/[^\d]/', '', $request->input('jumlah_bayar'));
        $request->merge(['jumlah_bayar' => (int) $jumlahRaw]);

        $validated = $request->validate([
            'id_metode_pembayaran' => 'required|exists:metode_pembayarans,id_metode',
            'id_jenis_pembayaran'  => 'required|exists:jenis_pembayarans,id_jenis_pembayaran',
            'tanggal_transaksi'    => 'required|date',
            'jumlah_bayar'         => 'required|integer|min:1',
            'bukti_pembayaran'     => 'required|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'keterangan'           => 'nullable|string',
        ], [
            'bukti_pembayaran.required' => 'Bukti pembayaran wajib diupload.',
        ]);

        $keluarga = $this->service->getById($id);

        if ($keluarga->jamaahs->isEmpty()) {
            return redirect()->back()->withInput()
                ->with('error', 'Keluarga ini belum memiliki jamaah.');
        }

        // Validasi: jumlah bayar tidak boleh melebihi sisa tagihan
        $sisaTagihan = (int) $keluarga->sisa_tagihan;
        if ($sisaTagihan > 0 && $validated['jumlah_bayar'] > $sisaTagihan) {
            return redirect()->back()->withInput()
                ->with('error', 'Jumlah bayar melebihi sisa tagihan (maks: Rp '
                    . number_format($sisaTagihan, 0, ',', '.') . ').');
        }

        // Upload bukti pembayaran
        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $file = $request->file('bukti_pembayaran');
            $filename = time() . '_bayar_klg_' . $id . '.' . $file->getClientOriginalExtension();
            $buktiPath = $file->storeAs('keluarga/bukti-pembayaran', $filename, 'public');
        }

        try {
            DB::transaction(function () use ($keluarga, $validated, $buktiPath) {
                $jumlahTotal = (int) $validated['jumlah_bayar'];

                // ============================================
                // ALOKASI PROPORSIONAL KE TIAP JAMAAH
                // ============================================
                $jamaahs = $keluarga->jamaahs->filter(function ($j) {
                    $sisa = max(0, (int) $j->total_tagihan_setelah_diskon - (int) $j->total_dibayar);
                    return $sisa > 0;
                });

                if ($jamaahs->isEmpty()) {
                    throw new \RuntimeException('Semua jamaah sudah lunas, tidak ada sisa tagihan.');
                }

                $totalSisaTagihan = $jamaahs->sum(function ($j) {
                    return max(0, (int) $j->total_tagihan_setelah_diskon - (int) $j->total_dibayar);
                });

                $alokasi = [];
                $teralokasi = 0;
                $jamaahsArr = $jamaahs->values();
                $lastIndex = $jamaahsArr->count() - 1;

                foreach ($jamaahsArr as $idx => $jamaah) {
                    $sisaJamaah = max(0, (int) $jamaah->total_tagihan_setelah_diskon - (int) $jamaah->total_dibayar);

                    if ($idx === $lastIndex) {
                        $bagian = $jumlahTotal - $teralokasi;
                    } else {
                        $bagian = (int) round(($sisaJamaah / $totalSisaTagihan) * $jumlahTotal);
                    }

                    $bagian = min($bagian, $sisaJamaah);

                    if ($bagian > 0) {
                        $alokasi[] = ['jamaah' => $jamaah, 'jumlah' => $bagian];
                        $teralokasi += $bagian;
                    }
                }

                if ($teralokasi < $jumlahTotal && count($alokasi) > 0) {
                    $alokasi[0]['jumlah'] += ($jumlahTotal - $teralokasi);
                }

                // ============================================
                // SIMPAN TRANSAKSI PER JAMAAH
                // ============================================
                foreach ($alokasi as $item) {
                    TransaksiPembayaran::create([
                        'id_jamaah'             => $item['jamaah']->id_jamaah,
                        'id_metode_pembayaran'  => $validated['id_metode_pembayaran'],
                        'id_jenis_transaksi'    => null,
                        'id_jenis_pembayaran'   => $validated['id_jenis_pembayaran'],
                        'tanggal_transaksi'     => $validated['tanggal_transaksi'],
                        'jumlah_bayar'          => $item['jumlah'],
                        'jenis_mutasi'          => 'masuk',
                        'bukti_pembayaran'      => $buktiPath,
                        'keterangan'            => $validated['keterangan'] ?? null,
                        'created_by'            => Auth::user()->name ?? 'System',
                    ]);

                    // Update total_dibayar & sisa_tagihan di tabel jamaahs
                    $item['jamaah']->increment('total_dibayar', $item['jumlah']);
                    $item['jamaah']->decrement('sisa_tagihan', $item['jumlah']);
                }

                $this->service->recalculateKeluarga($keluarga->id_keluarga);
            });

            return redirect()->route('transaksional.keluarga.pembayaran', $id)
                ->with('success', 'Pembayaran sebesar Rp '
                    . number_format($validated['jumlah_bayar'], 0, ',', '.')
                    . ' berhasil diproses!');
        } catch (\Exception $e) {
            if ($buktiPath && Storage::disk('public')->exists($buktiPath)) {
                Storage::disk('public')->delete($buktiPath);
            }
            return redirect()->back()->withInput()
                ->with('error', 'Gagal memproses pembayaran: ' . $e->getMessage());
        }
    }

    public function prosesRefund(Request $request, $id)
    {
        $jumlahRefundRaw = preg_replace('/[^\d]/', '', $request->input('jumlah_refund'));
        $request->merge(['jumlah_refund' => (int) $jumlahRefundRaw]);

        $validated = $request->validate([
            'id_metode_pembayaran' => 'required|exists:metode_pembayarans,id_metode',
            'id_jamaah'            => 'required|exists:jamaahs,id_jamaah',
            'tanggal_transaksi'    => 'required|date',
            'jumlah_refund'        => 'required|integer|min:1',
            'bukti_pembayaran'     => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'keterangan'           => 'nullable|string',
            'keterangan_refund'    => 'nullable|string',
        ]);

        $keluarga = $this->service->getById($id);

        $jamaahValid = $keluarga->jamaahs->firstWhere('id_jamaah', (int) $validated['id_jamaah']);
        if (!$jamaahValid) {
            return redirect()->back()->withInput()
                ->with('error', 'Jamaah penerima refund tidak valid untuk keluarga ini.');
        }

        if ($validated['jumlah_refund'] > (int) $keluarga->sisa_kelebihan_bayar) {
            return redirect()->back()->withInput()
                ->with('error', 'Jumlah refund melebihi sisa kelebihan bayar.');
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $file = $request->file('bukti_pembayaran');
            $filename = time() . '_refund_klg_' . $id . '.' . $file->getClientOriginalExtension();
            $buktiPath = $file->storeAs('keluarga/bukti-refund', $filename, 'public');
        }

        try {
            $jenisRefund = JenisPembayaran::byKode('REFUND')->first();
            if (!$jenisRefund) {
                $jenisRefund = JenisPembayaran::create([
                    'nama'       => 'Refund',
                    'keterangan' => 'Pengembalian dana (kelebihan bayar)',
                ]);
            }

            TransaksiPembayaran::create([
                'id_jamaah'             => $validated['id_jamaah'],
                'id_metode_pembayaran'  => $validated['id_metode_pembayaran'],
                'id_jenis_transaksi'    => null,
                'id_jenis_pembayaran'   => $jenisRefund->id_jenis_pembayaran,
                'tanggal_transaksi'     => $validated['tanggal_transaksi'],
                'jumlah_bayar'          => $validated['jumlah_refund'],
                'jenis_mutasi'          => 'keluar',
                'bukti_pembayaran'      => $buktiPath,
                'keterangan'            => $validated['keterangan'] ?? $validated['keterangan_refund'] ?? null,
                'created_by'            => Auth::user()->name ?? 'System',
            ]);

            $this->service->recalculateKeluarga($id);

            return redirect()->route('transaksional.keluarga.pembayaran', $id)
                ->with('success', 'Refund sebesar Rp '
                    . number_format($validated['jumlah_refund'], 0, ',', '.') . ' berhasil diproses!');
        } catch (\Exception $e) {
            if ($buktiPath && Storage::disk('public')->exists($buktiPath)) {
                Storage::disk('public')->delete($buktiPath);
            }
            return redirect()->back()->withInput()
                ->with('error', 'Gagal memproses refund: ' . $e->getMessage());
        }
    }

    public function hapusTransaksi($id)
    {
        $transaksi = TransaksiPembayaran::with('jamaah')->findOrFail($id);
        $keluargaId = $transaksi->jamaah?->id_keluarga;

        if ($transaksi->bukti_pembayaran && Storage::disk('public')->exists($transaksi->bukti_pembayaran)) {
            Storage::disk('public')->delete($transaksi->bukti_pembayaran);
        }
        $transaksi->delete();

        if ($keluargaId) {
            $this->service->recalculateKeluarga($keluargaId);
            return redirect()->route('transaksional.keluarga.pembayaran', $keluargaId)
                ->with('success', 'Transaksi pembayaran berhasil dihapus!');
        }

        return redirect()->back()->with('success', 'Transaksi pembayaran berhasil dihapus!');
    }

    // ==========================================
    // AJAX — fitur lama
    // ==========================================
    public function getKeberangkatanByProduk(Request $request)
    {
        $request->validate([
            'produk_paket' => 'required|string|exists:produk_pakets,nama_produk',
        ]);

        $produk = ProdukPaket::where('nama_produk', $request->produk_paket)->firstOrFail();
        $keberangkatan = ProdukKeberangkatan::query()
            ->where('produk_paket_id', $produk->id_produk)
            ->where('is_active', true)
            ->orderBy('tahun')->orderBy('bulan')
            ->get();

        $bulanNama = [
            1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
            7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember',
        ];

        $data = $keberangkatan->map(fn($k) => [
            'id'    => (int) $k->id,
            'bulan' => (int) $k->bulan,
            'tahun' => (int) $k->tahun,
            'label' => $bulanNama[(int)$k->bulan] . ' ' . $k->tahun,
        ]);

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function getHargaProdukByBulan(Request $request)
    {
        $request->validate([
            'produk_paket' => 'required|string|exists:produk_pakets,nama_produk',
            'bulan'        => 'required|integer|min:1|max:12',
            'tahun'        => 'required|integer|min:2000',
        ]);

        $produk = ProdukPaket::where('nama_produk', $request->produk_paket)->firstOrFail();

        $harga = ProdukHargaBulanan::query()
            ->where('produk_paket_id', $produk->id_produk)
            ->where('bulan', $request->bulan)
            ->where('tahun', $request->tahun)
            ->where('is_active', true)
            ->first();

        if (!$harga) {
            return response()->json([
                'success' => false,
                'error' => 'Harga tidak ditemukan untuk periode ini.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'harga' => (int) $harga->harga,
            'harga_formatted' => 'Rp ' . number_format((int)$harga->harga, 0, ',', '.'),
            'bulan' => (int) $harga->bulan,
            'tahun' => (int) $harga->tahun,
            'kuota' => (int) $harga->kuota,
        ]);
    }

    public function getKamarsByHotel($idHotel)
    {
        $hotel = Hotel::findOrFail($idHotel);
        $kamars = Kamar::where('id_hotel', $idHotel)->orderBy('tipe_kamar')->get();

        if ($kamars->isEmpty()) {
            return response()->json([
                'html' => '<p class="text-sm text-gray-400 text-center py-3">Hotel ini belum memiliki data kamar.</p>',
                'count' => 0,
                'hotel' => ['nama' => $hotel->nama_hotel, 'kota' => $hotel->kota],
            ]);
        }

        $html = '';
        foreach ($kamars as $kamar) {
            $kamarId        = $kamar->id_kamar ?? $kamar->id;
            $tipeKamar      = e($kamar->tipe_kamar);
            $harga          = (int) ($kamar->harga ?? 0);
            $hargaFormatted = 'Rp ' . number_format($harga, 0, ',', '.');

            $html .= '<div class="kamar-item bg-white border border-gray-200 rounded-lg p-2">'
                . '<label class="flex items-start gap-2 cursor-pointer">'
                . '<input type="checkbox" class="kamar-checkbox w-4 h-4 text-orange-500 border-gray-300 rounded focus:ring-orange-500 mt-0.5" '
                . 'value="' . $kamarId . '" data-tipe="' . $tipeKamar . '" data-harga="' . $harga . '">'
                . '<div class="flex-1">'
                . '<div class="flex items-center justify-between">'
                . '<p class="text-xs font-medium text-gray-700">' . $tipeKamar . '</p>'
                . '<p class="text-xs font-bold text-orange-600">' . $hargaFormatted . ' / pax</p>'
                . '</div>'
                . '<div class="grid grid-cols-2 gap-1 mt-1">'
                . '<div><label class="block text-[10px] text-gray-500">Jumlah Pax</label>'
                . '<input type="number" class="kamar-jumlah-pax w-full px-1.5 py-1 border border-gray-200 rounded text-xs bg-gray-50" value="1" min="1" readonly></div>'
                . '<div><label class="block text-[10px] text-gray-500">Harga/Pax</label>'
                . '<input type="text" class="kamar-harga-pax w-full px-1.5 py-1 border border-gray-200 rounded text-xs disabled:opacity-50 disabled:bg-gray-50" '
                . 'value="' . $hargaFormatted . '" oninput="formatRupiahKamar(this)" onblur="formatRupiahKamar(this)" disabled></div>'
                . '</div>'
                . '<div class="mt-1 text-[10px] text-orange-600 text-right">'
                . 'Subtotal: <span class="font-bold subtotal-value">' . $hargaFormatted . '</span>'
                . '</div>'
                . '</div></label></div>';
        }

        return response()->json([
            'html' => $html,
            'count' => $kamars->count(),
            'hotel' => ['nama' => $hotel->nama_hotel, 'kota' => $hotel->kota],
        ]);
    }

    // ==========================================
    // FLOW
    // ==========================================
    public function flowBulan(Request $request)
    {
        $request->validate([
            'produk_paket' => 'required|string|exists:produk_pakets,nama_produk',
        ]);
        return response()->json([
            'success' => true,
            'data' => $this->service->flowGetBulan($request->produk_paket),
        ]);
    }

    public function flowPeriodeHarga(Request $request)
    {
        $request->validate([
            'keberangkatan_id' => 'required|integer|exists:produk_keberangkatans,id',
        ]);
        return response()->json([
            'success' => true,
            'data' => $this->service->flowGetPeriodeHarga((int) $request->keberangkatan_id),
        ]);
    }

    public function flowKota(Request $request)
    {
        $request->validate([
            'keberangkatan_id' => 'required|integer|exists:produk_keberangkatans,id',
            'bulan_harga'      => 'nullable|integer|min:1|max:12',
            'tahun_harga'      => 'nullable|integer|min:2000',
        ]);
        return response()->json([
            'success' => true,
            'data' => $this->service->flowGetKota(
                (int) $request->keberangkatan_id,
                $request->bulan_harga ? (int) $request->bulan_harga : null,
                $request->tahun_harga ? (int) $request->tahun_harga : null
            ),
        ]);
    }

    public function flowHarga(Request $request)
    {
        $request->validate([
            'keberangkatan_id' => 'required|integer|exists:produk_keberangkatans,id',
            'kota_asal_id'     => 'required|integer|exists:kota_asals,id_kota',
            'bulan_harga'      => 'nullable|integer|min:1|max:12',
            'tahun_harga'      => 'nullable|integer|min:2000',
        ]);
        $result = $this->service->flowGetHarga(
            (int) $request->keberangkatan_id,
            (int) $request->kota_asal_id,
            $request->bulan_harga ? (int) $request->bulan_harga : null,
            $request->tahun_harga ? (int) $request->tahun_harga : null
        );
        return response()->json($result, ($result['success'] ?? false) ? 200 : 404);
    }

    // ==========================================
    // CETAK PEMBAYARAN
    // ==========================================
    public function cetakPembayaran($id)
    {
        $keluarga = $this->service->getByIdWithRelations($id);

        $idJamaahs = $keluarga->jamaahs->pluck('id_jamaah')->toArray();

        $transaksis = TransaksiPembayaran::with([
                'jamaah',
                'metodePembayaran',
                'jenisPembayaran',
                'jenisTransaksi',
            ])
            ->whereIn('id_jamaah', $idJamaahs)
            ->orderBy('created_at', 'asc')
            ->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('keluargas.pdf-pembayaran', [
            'keluarga' => $keluarga,
            'transaksis' => $transaksis,
            'tanggal_cetak' => now()->format('d/m/Y H:i:s'),
            'dicetak_oleh' => Auth::user()->name ?? 'System',
        ]);
        $pdf->setPaper('A4', 'portrait');

        return $pdf->download('Pembayaran_Keluarga_' . $keluarga->nama_keluarga
            . '_' . date('Ymd_His') . '.pdf');
    }
}
