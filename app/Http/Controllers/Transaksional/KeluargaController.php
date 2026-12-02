<?php
// app/Http/Controllers/Transaksional/KeluargaController.php

namespace App\Http\Controllers\Transaksional;

use App\Http\Controllers\Controller;
use App\Services\KeluargaService;
use App\Models\Agent;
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
use Illuminate\Validation\Rule;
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
        $filters = $request->only(['search', 'status_pembayaran', 'produk_paket']);
        $data = $this->service->getAll($filters);

        if ($request->ajax()) {
            return view('keluargas.table', compact('data'));
        }
        return view('keluargas.index', compact('data'));
    }

    public function create()
    {
        $produkPakets   = ProdukPaket::query()
            ->where('is_active', true)
            ->orderBy('nama_produk')
            ->get(['id_produk', 'nama_produk', 'durasi_hari', 'kategori']);
        $kotaAsals      = KotaAsal::orderBy('nama_kota')->get();
        $diskons        = Diskon::orderBy('nama_diskon')->get();
        $hotelOptions   = Hotel::orderBy('kota')->orderBy('nama_hotel')->get();
        $agents         = Agent::orderBy('name')->get();
        $hubunganOptions = [
            'Kepala Keluarga', 'Istri', 'Suami', 'Anak', 'Ayah', 'Ibu',
            'Kakak', 'Adik', 'Saudara', 'Kakek', 'Nenek', 'Lainnya',
        ];

        return view('keluargas.create', compact(
            'produkPakets',
            'kotaAsals',
            'diskons',
            'hotelOptions',
            'agents',
            'hubunganOptions'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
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
            'kota_asal_default'       => 'nullable|string|exists:kota_asals,nama_kota',
            'harga_default'           => 'nullable|integer|min:0',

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
            'jamaahs.*.kota_asal' => 'nullable|string|max:50|exists:kota_asals,nama_kota',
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
        ], [
            'jamaahs.required' => 'Minimal 1 jamaah harus diisi.',
        ]);

        $validated['fee_agent'] = (int) ($validated['fee_agent'] ?? 0);

        // Upload file jamaah
        foreach ($validated['jamaahs'] as $index => $jamaahData) {
            foreach (['file_ktp_kk', 'file_vaksin', 'file_visa', 'file_paspor'] as $field) {
                if ($request->hasFile("jamaahs.{$index}.{$field}")) {
                    $file = $request->file("jamaahs.{$index}.{$field}");
                    $filename = time() . '_' . $index . '_' . str_replace('file_', '', $field)
                        . '.' . $file->getClientOriginalExtension();
                    $path = $file->storeAs('jamaah/dokumen', $filename, 'public');
                    $validated['jamaahs'][$index][$field] = $path;
                } else {
                    unset($validated['jamaahs'][$index][$field]);
                }
            }
        }

        try {
            $keluarga = $this->service->create($validated);
            return redirect()->route('transaksional.keluarga.index')
                ->with('success', "Keluarga '{$keluarga->nama_keluarga}' berhasil ditambahkan!");
        } catch (\Exception $e) {
            // Cleanup file yang sudah terlanjur diupload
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
        $keluarga = $this->service->getByIdWithRelations($id);
        return view('keluargas.show', compact('keluarga'));
    }

    public function edit($id)
    {
        $keluarga       = $this->service->getById($id);
        $produkPakets   = ProdukPaket::query()
            ->where('is_active', true)
            ->orderBy('nama_produk')
            ->get(['id_produk', 'nama_produk', 'durasi_hari', 'kategori']);
        $kotaAsals      = KotaAsal::orderBy('nama_kota')->get();
        $diskons        = Diskon::orderBy('nama_diskon')->get();
        $hotelOptions   = Hotel::orderBy('kota')->orderBy('nama_hotel')->get();
        $agents         = Agent::orderBy('name')->get();
        $hubunganOptions = [
            'Kepala Keluarga', 'Istri', 'Suami', 'Anak', 'Ayah', 'Ibu',
            'Kakak', 'Adik', 'Saudara', 'Kakek', 'Nenek', 'Lainnya',
        ];

        // Prefill flow dari jamaah pertama (kepala keluarga)
        $kepala = $keluarga->jamaahs->sortByDesc('is_kepala_keluarga')->first();
        $prefill = [
            'produk'         => $keluarga->produk_paket,
            'keberangkatan'  => null,
            'bulan_harga'    => null,
            'tahun_harga'    => null,
            'harga_id'       => null,
            'kota_nama'      => null,
        ];

        if ($kepala) {
            $keb = $kepala->keberangkatan->first();
            if ($keb) {
                $prefill['keberangkatan'] = (int) $keb->id;
                $prefill['bulan_harga']   = (int) ($keb->pivot->bulan_harga ?? 0);
                $prefill['tahun_harga']   = (int) ($keb->pivot->tahun_harga ?? 0);
                $prefill['harga_id']      = (int) ($keb->pivot->id_produk_harga_bulanan ?? 0);
            }
            $prefill['kota_nama'] = $kepala->kota_asal;
        }

        return view('keluargas.edit', compact(
            'keluarga',
            'produkPakets',
            'kotaAsals',
            'diskons',
            'hotelOptions',
            'agents',
            'hubunganOptions',
            'prefill'
        ));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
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
            'kota_asal_default'       => 'nullable|string|exists:kota_asals,nama_kota',
            'harga_default'           => 'nullable|integer|min:0',

            'upgrade_hotels' => 'nullable|array',
            'upgrade_hotels.*.id_hotel' => 'required_with:upgrade_hotels|exists:hotels,id_hotel',
            'upgrade_hotels.*.id_kamar' => 'nullable|exists:kamars,id_kamar',
            'upgrade_hotels.*.tipe_kamar' => 'nullable|string|max:100',
            'upgrade_hotels.*.jumlah_pax' => 'nullable|integer|min:1',
            'upgrade_hotels.*.harga_per_pax' => 'nullable|integer|min:0',
            'upgrade_hotels.*.catatan' => 'nullable|string',

            'jamaahs' => 'required|array|min:1',
            'jamaahs.*.id_jamaah' => 'nullable|integer|exists:jamaahs,id_jamaah',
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
            'jamaahs.*.kota_asal' => 'nullable|string|max:50|exists:kota_asals,nama_kota',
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
        ]);

        $validated['fee_agent'] = (int) ($validated['fee_agent'] ?? 0);

        // Upload file jamaah
        foreach ($validated['jamaahs'] as $index => $jamaahData) {
            foreach (['file_ktp_kk', 'file_vaksin', 'file_visa', 'file_paspor'] as $field) {
                if ($request->hasFile("jamaahs.{$index}.{$field}")) {
                    if (!empty($jamaahData['id_jamaah'])) {
                        $oldJamaah = \App\Models\Jamaah::find($jamaahData['id_jamaah']);
                        if ($oldJamaah && $oldJamaah->$field && Storage::disk('public')->exists($oldJamaah->$field)) {
                            Storage::disk('public')->delete($oldJamaah->$field);
                        }
                    }
                    $file = $request->file("jamaahs.{$index}.{$field}");
                    $filename = time() . '_' . $index . '_' . str_replace('file_', '', $field)
                        . '.' . $file->getClientOriginalExtension();
                    $path = $file->storeAs('jamaah/dokumen', $filename, 'public');
                    $validated['jamaahs'][$index][$field] = $path;
                } else {
                    unset($validated['jamaahs'][$index][$field]);
                }
            }
        }

        try {
            $keluarga = $this->service->update($id, $validated);
            return redirect()->route('transaksional.keluarga.index')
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
        return redirect()->route('transaksional.keluarga.index')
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

        $transaksis = TransaksiPembayaran::with(['metodePembayaran', 'jenisPembayaran', 'jenisTransaksi'])
            ->where('id_keluarga', $id)
            ->orderBy('created_at', 'asc')
            ->get();

        return view('keluargas.pembayaran', compact(
            'keluarga', 'metodePembayarans', 'jenisPembayarans', 'transaksis'
        ));
    }

    public function bayar(Request $request, $id)
    {
        $jumlahBayarRaw = preg_replace('/[^\d]/', '', $request->input('jumlah_bayar'));
        $request->merge(['jumlah_bayar' => (int) $jumlahBayarRaw]);

        $validated = $request->validate([
            'id_metode_pembayaran' => 'required|exists:metode_pembayarans,id_metode',
            'id_jenis_pembayaran'  => 'required|exists:jenis_pembayarans,id_jenis_pembayaran',
            'tanggal_transaksi'    => 'required|date',
            'jumlah_bayar'         => 'required|integer|min:1',
            'bukti_pembayaran'     => 'required|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'keterangan'           => 'nullable|string',
        ]);

        $keluarga        = $this->service->getById($id);
        $totalTagihan    = $keluarga->total_tagihan;
        $totalDibayar    = $keluarga->total_dibayar;
        $jumlahBayar     = $validated['jumlah_bayar'];
        $jenisPembayaran = JenisPembayaran::find($validated['id_jenis_pembayaran']);
        $kode            = $jenisPembayaran->kode;

        $sisaSaatIni = max(0, $totalTagihan - $totalDibayar);

        if ($kode === 'LUNAS' && $jumlahBayar < $sisaSaatIni) {
            return redirect()->back()->with('error', 'Jumlah bayar untuk pelunasan harus sebesar sisa tagihan: Rp '
                . number_format($sisaSaatIni, 0, ',', '.'));
        }
        if ($kode === 'REFUND') {
            return redirect()->back()->with('error', 'Refund tidak bisa lewat form pembayaran.');
        }
        if ($jumlahBayar > $sisaSaatIni) {
            return redirect()->back()->with('error', 'Jumlah bayar melebihi sisa tagihan!');
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $file = $request->file('bukti_pembayaran');
            $filename = time() . '_bukti_klg_' . $id . '.' . $file->getClientOriginalExtension();
            $buktiPath = $file->storeAs('keluarga/bukti-pembayaran', $filename, 'public');
        }

        TransaksiPembayaran::create([
            'id_keluarga'           => $id,
            'id_jamaah'             => null,
            'id_metode_pembayaran'  => $validated['id_metode_pembayaran'],
            'id_jenis_transaksi'    => null,
            'id_jenis_pembayaran'   => $jenisPembayaran->id_jenis_pembayaran,
            'tanggal_transaksi'     => $validated['tanggal_transaksi'],
            'jumlah_bayar'          => $jumlahBayar,
            'jenis_mutasi'          => 'masuk',
            'bukti_pembayaran'      => $buktiPath,
            'keterangan'            => $validated['keterangan'] ?? null,
            'created_by'            => Auth::user()->name ?? 'System',
        ]);

        $this->service->recalculateKeluarga($id);

        return redirect()->route('transaksional.keluarga.pembayaran', $id)
            ->with('success', "Pembayaran {$jenisPembayaran->nama} sebesar Rp "
                . number_format($jumlahBayar, 0, ',', '.') . " berhasil!");
    }

    public function prosesRefund(Request $request, $id)
    {
        $jumlahRefundRaw = preg_replace('/[^\d]/', '', $request->input('jumlah_refund'));
        $request->merge(['jumlah_refund' => (int) $jumlahRefundRaw]);

        $validated = $request->validate([
            'id_metode_pembayaran' => 'required|exists:metode_pembayarans,id_metode',
            'tanggal_transaksi'    => 'required|date',
            'jumlah_refund'        => 'required|integer|min:1',
            'bukti_pembayaran'     => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'keterangan'           => 'nullable|string',
            'keterangan_refund'    => 'nullable|string',
        ]);

        $keluarga = $this->service->getById($id);

        if ($validated['jumlah_refund'] > (int) $keluarga->sisa_kelebihan_bayar) {
            return redirect()->back()->with('error',
                'Jumlah refund melebihi sisa kelebihan bayar.');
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
                'id_keluarga'           => $id,
                'id_jamaah'             => null,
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
        $transaksi = TransaksiPembayaran::findOrFail($id);
        $keluargaId = $transaksi->id_keluarga;

        if ($transaksi->bukti_pembayaran && Storage::disk('public')->exists($transaksi->bukti_pembayaran)) {
            Storage::disk('public')->delete($transaksi->bukti_pembayaran);
        }
        $transaksi->delete();

        $this->service->recalculateKeluarga($keluargaId);

        return redirect()->route('transaksional.keluarga.pembayaran', $keluargaId)
            ->with('success', 'Transaksi pembayaran berhasil dihapus!');
    }

    // ==========================================
    // AJAX — fitur lama (dipertahankan untuk kompatibilitas)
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
    // FLOW: Produk -> Bulan -> Periode Harga -> Kota -> Harga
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

        $transaksis = TransaksiPembayaran::with(['metodePembayaran', 'jenisPembayaran', 'jenisTransaksi'])
            ->where('id_keluarga', $id)
            ->orderBy('created_at', 'asc')
            ->get();

        // Generate PDF dengan dompdf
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
