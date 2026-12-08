<?php
// app/Services/JamaahService.php

namespace App\Services;

use App\Models\Jamaah;
use App\Models\JamaahUpgradeHotel;
use App\Models\ProdukPaket;
use App\Models\ProdukHargaBulanan;
use App\Models\ProdukKeberangkatan;
use App\Models\KotaAsal;
use App\Models\Diskon;
use App\Models\JenisPembayaran;
use App\Models\TransaksiPembayaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class JamaahService
{
    // ==========================================
    // READ
    // ==========================================
  public function getAll(array $filters = [])
{
    $query = Jamaah::with([
        'diskon',
        'keluarga',
        'keberangkatan',
        'upgradeHotels.hotel',
        'upgradeHotels.kamar',
    ]);

    // Filter search (LIKE multi-kolom)
    if (!empty($filters['search'])) {
        $search = $filters['search'];
        $query->where(function ($q) use ($search) {
            $q->where('nama_lengkap', 'like', "%{$search}%")
              ->orWhere('nomor_paspor', 'like', "%{$search}%")
              ->orWhere('id_keberangkatan', 'like', "%{$search}%")
              ->orWhere('produk_paket', 'like', "%{$search}%")
              ->orWhere('nik', 'like', "%{$search}%")
              ->orWhere('agent_name', 'like', "%{$search}%")
              ->orWhere('provinsi', 'like', "%{$search}%")
              ->orWhere('kota_kabupaten', 'like', "%{$search}%");
        });
    }

    // Filter exact match
    if (!empty($filters['status_pembayaran'])) {
        $query->where('status_pembayaran', $filters['status_pembayaran']);
    }
    if (!empty($filters['jenis_kelamin'])) {
        $query->where('jenis_kelamin', $filters['jenis_kelamin']);
    }
    if (!empty($filters['status_kawin'])) {
        $query->where('status_kawin', $filters['status_kawin']);
    }
    if (!empty($filters['produk_paket'])) {
        $query->where('produk_paket', $filters['produk_paket']);
    }
    if (!empty($filters['agent_name'])) {
        if ($filters['agent_name'] === '__none__') {
            $query->whereNull('agent_name');
        } else {
            $query->where('agent_name', $filters['agent_name']);
        }
    }

    // Filter sumber data
    if (!empty($filters['sumber_data'])) {
        if ($filters['sumber_data'] == 'keluarga') {
            $query->whereNotNull('id_keluarga');
        } elseif ($filters['sumber_data'] == 'jamaah') {
            $query->whereNull('id_keluarga');
        }
    }

    // Filter kelebihan bayar
    if (!empty($filters['has_kelebihan'])) {
        if ($filters['has_kelebihan'] === '1') {
            $query->where('sisa_kelebihan_bayar', '>', 0);
        } elseif ($filters['has_kelebihan'] === '0') {
            $query->where(function ($q) {
                $q->where('sisa_kelebihan_bayar', 0)
                  ->orWhereNull('sisa_kelebihan_bayar');
            });
        }
    }

    // Filter status passport (lengkap / belum lengkap)
    if (!empty($filters['status_passport'])) {
        $fields = ['nomor_paspor', 'paspor_expired', 'paspor_terbit', 'paspor_diterbitkan_di'];
        if ($filters['status_passport'] === 'lengkap') {
            foreach ($fields as $f) {
                $query->whereNotNull($f)->where($f, '!=', '');
            }
        } else { // belum_lengkap
            $query->where(function ($q) use ($fields) {
                foreach ($fields as $f) {
                    $q->orWhereNull($f)->orWhere($f, '');
                }
            });
        }
    }

    // Filter status dokumen (lengkap / belum lengkap)
    if (!empty($filters['status_dokumen'])) {
        $fields = ['file_ktp_kk', 'file_vaksin', 'file_visa', 'file_paspor'];
        if ($filters['status_dokumen'] === 'lengkap') {
            foreach ($fields as $f) {
                $query->whereNotNull($f)->where($f, '!=', '');
            }
        } else { // belum_lengkap
            $query->where(function ($q) use ($fields) {
                foreach ($fields as $f) {
                    $q->orWhereNull($f)->orWhere($f, '');
                }
            });
        }
    }

    // Filter bulan keberangkatan (via relasi pivot)
    if (!empty($filters['bulan_keberangkatan'])) {
        $query->whereHas('keberangkatan', function ($q) use ($filters) {
            $q->where('jamaah_keberangkatans.bulan_keberangkatan', $filters['bulan_keberangkatan']);
        });
    }

    // Filter tahun keberangkatan (via relasi pivot)
    if (!empty($filters['tahun_keberangkatan'])) {
        $query->whereHas('keberangkatan', function ($q) use ($filters) {
            $q->where('jamaah_keberangkatans.tahun_keberangkatan', $filters['tahun_keberangkatan']);
        });
    }

    return $query->orderBy('created_at', 'desc')->paginate(10);
}

public function getFilterOptions()
{
    return [
        'statusPembayaranList' => [
            ''           => 'Semua Status',
            'Belum Bayar' => 'Belum Bayar',
            'DP'          => 'DP',
            'Setoran'     => 'Setoran',
            'Lunas'       => 'Lunas',
        ],
        'jenisKelaminList' => [
            ''  => 'Semua Gender',
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
        ],
        'statusKawinList' => [
            ''              => 'Semua Status Kawin',
            'Belum Kawin'   => 'Belum Kawin',
            'Kawin'         => 'Kawin',
            'Cerai Hidup'   => 'Cerai Hidup',
            'Cerai Mati'    => 'Cerai Mati',
        ],
        'sumberDataList' => [
            ''         => 'Semua Sumber',
            'keluarga' => 'Dari Keluarga',
            'jamaah'   => 'Input Mandiri',
        ],
        'statusPassportList' => [
            ''             => 'Semua Passport',
            'lengkap'      => 'Lengkap',
            'belum_lengkap' => 'Belum Lengkap',
        ],
        'statusDokumenList' => [
            ''             => 'Semua Dokumen',
            'lengkap'      => 'Lengkap',
            'belum_lengkap' => 'Belum Lengkap',
        ],
        'hasKelebihanList' => [
            ''  => 'Semua',
            '1' => 'Ada Kelebihan',
            '0' => 'Tidak Ada',
        ],
        'produkPaketList' => $this->getProdukPaketDistinct(),
        'agentList'       => $this->getAgentDistinct(),
    ];
}

private function getProdukPaketDistinct()
{
    $list = ['' => 'Semua Produk'];
    $produks = Jamaah::query()
        ->whereNotNull('produk_paket')
        ->where('produk_paket', '!=', '')
        ->distinct()
        ->orderBy('produk_paket')
        ->pluck('produk_paket');
    foreach ($produks as $p) {
        $list[$p] = $p;
    }
    return $list;
}

private function getAgentDistinct()
{
    $list = ['' => 'Semua Agent', '__none__' => 'Tanpa Agent'];
    $agents = Jamaah::query()
        ->whereNotNull('agent_name')
        ->where('agent_name', '!=', '')
        ->distinct()
        ->orderBy('agent_name')
        ->pluck('agent_name');
    foreach ($agents as $a) {
        $list[$a] = $a;
    }
    return $list;
}

    public function getById($id)
    {
        return Jamaah::with([
            'diskon',
            'keluarga.upgradeHotels.hotel',
            'keluarga.jamaahs',
            'keberangkatan',
            'upgradeHotels.hotel',
            'upgradeHotels.kamar',
        ])->findOrFail($id);
    }

    public function getByIdWithRelations($id)
    {
        return Jamaah::with([
            'keluarga.upgradeHotels.hotel',
            'keluarga.jamaahs',
            'transaksis.metodePembayaran',
            'transaksis.jenisPembayaran',
            'transaksis.jenisTransaksi',
            'diskon',
            'keberangkatan',
            'upgradeHotels.hotel',
            'upgradeHotels.kamar',
        ])->findOrFail($id);
    }

    // ==========================================
    // CREATE
    // ==========================================
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['id_keberangkatan'])) {
                $produk = ProdukPaket::where('nama_produk', $data['produk_paket'])->first();
                $kodeProduk = $produk ? ('PRD' . $produk->id_produk) : 'PKT';
                $data['id_keberangkatan'] = $this->generateIdKeberangkatan($kodeProduk);
            }

            $kota = KotaAsal::where('nama_kota', $data['kota_asal'] ?? null)->first();
            if ($kota) {
                $data['pulau'] = $kota->pulau;
                $data['bandara_keberangkatan'] = $kota->bandara_terdekat;
            }

            $data['agent_name'] = $data['agent_name'] ?? null;
            $data['fee_agent'] = (int) ($data['fee_agent'] ?? 0);

            $data['is_pembuatan_passport'] = (bool) ($data['is_pembuatan_passport'] ?? false);
            $data['pendampingan_fee'] = (int) ($data['pendampingan_fee'] ?? 0);
            $data['pendampingan_fee_petugas'] = (int) ($data['pendampingan_fee_petugas'] ?? 0);

            if (!$data['is_pembuatan_passport']) {
                $data['pendampingan_fee_petugas'] = 0;
            }

            $data['status_kawin'] = $data['status_kawin'] ?? null;
            $data['provinsi'] = $data['provinsi'] ?? null;

            $diskonData = null;
            $nilaiDiskon = 0;
            if (!empty($data['id_diskon'])) {
                $diskonData = Diskon::find($data['id_diskon']);
                if ($diskonData && $diskonData->is_available) {
                    $nilaiDiskon = $diskonData->nilai_diskon;
                }
            }

            $data['total_dibayar'] = (int) ($data['total_dibayar'] ?? 0);
            $data['total_refund'] = 0;

            $keberangkatanData = $data['keberangkatan_data'] ?? [];
            unset($data['keberangkatan_data']);

            $upgradeHotels = $data['upgrade_hotels'] ?? [];
            unset($data['upgrade_hotels']);

            $this->validateKuota($keberangkatanData);

            if (!empty($keberangkatanData)) {
                $first = $keberangkatanData[0];
                $keberangkatanId = $first['id_produk_keberangkatan'] ?? null;
                if ($keberangkatanId) {
                    $keberangkatanFirst = ProdukKeberangkatan::find($keberangkatanId);
                    if ($keberangkatanFirst) {
                        $data['bulan_keberangkatan'] = (int) $keberangkatanFirst->bulan;
                        $data['tahun_keberangkatan'] = (int) $keberangkatanFirst->tahun;
                        $data['bulan_harga'] = !empty($first['bulan_harga'])
                            ? (int) $first['bulan_harga']
                            : (int) $keberangkatanFirst->bulan;
                        $data['tahun_harga'] = !empty($first['tahun_harga'])
                            ? (int) $first['tahun_harga']
                            : (int) $keberangkatanFirst->tahun;
                    }
                }
            }

            $hargaProduk = 0;
            if (!empty($keberangkatanData)) {
                $hargaProduk = (int) ($keberangkatanData[0]['harga'] ?? 0);
            }

            $totalUpgrade = 0;
            foreach ($upgradeHotels as $up) {
                $hargaPerPax = (int) ($up['harga_per_pax'] ?? 0);
                $jumlahPax   = (int) ($up['jumlah_pax'] ?? 1);
                $totalUpgrade += $hargaPerPax * $jumlahPax;
            }

            $passportFee = $data['pendampingan_fee'] + $data['pendampingan_fee_petugas'];
            $totalTagihanKotor = $hargaProduk + $passportFee + $totalUpgrade;
            $totalTagihanSetelahDiskon = max(0, $totalTagihanKotor - $nilaiDiskon);

            $data['total_tagihan_sebelum_diskon'] = $totalTagihanKotor;
            $data['nilai_diskon'] = $nilaiDiskon;
            $data['total_diskon'] = $nilaiDiskon;
            $data['total_tagihan_setelah_diskon'] = $totalTagihanSetelahDiskon;

            $sisa = max(0, $totalTagihanSetelahDiskon - $data['total_dibayar']);
            $kelebihan = max(0, $data['total_dibayar'] - $totalTagihanSetelahDiskon);

            $data['sisa_tagihan'] = $sisa;
            $data['sisa_kelebihan_bayar'] = max(0, $kelebihan - (int) ($data['total_refund'] ?? 0));

            if ($sisa <= 0) {
                $data['status_pembayaran'] = 'Lunas';
            } else {
                $data['status_pembayaran'] = $this->determinePaymentStatus(
                    $data['total_dibayar'],
                    $totalTagihanSetelahDiskon
                );
            }

            $jamaah = Jamaah::create($data);

            $this->saveUpgradeHotels($jamaah->id_jamaah, $upgradeHotels);

            if (!empty($keberangkatanData)) {
                $pivotData = [];
                foreach ($keberangkatanData as $item) {
                    $keberangkatanId = $item['id_produk_keberangkatan'] ?? null;
                    if (!$keberangkatanId) continue;

                    $keberangkatan = ProdukKeberangkatan::find($keberangkatanId);
                    if (!$keberangkatan) continue;

                    $bulanHarga = !empty($item['bulan_harga'])
                        ? (int) $item['bulan_harga']
                        : (int) $keberangkatan->bulan;

                    $tahunHarga = !empty($item['tahun_harga'])
                        ? (int) $item['tahun_harga']
                        : (int) $keberangkatan->tahun;

                    $pivotData[$keberangkatanId] = [
                        'id_produk_harga_bulanan' => !empty($item['id_produk_harga_bulanan'])
                            ? $item['id_produk_harga_bulanan']
                            : null,
                        'bulan_keberangkatan' => (int) $keberangkatan->bulan,
                        'tahun_keberangkatan' => (int) $keberangkatan->tahun,
                        'bulan_harga' => $bulanHarga,
                        'tahun_harga' => $tahunHarga,
                        'harga' => (int) ($item['harga'] ?? 0),
                    ];
                }
                if (!empty($pivotData)) {
                    $jamaah->keberangkatan()->attach($pivotData);
                }
            }

            if ($diskonData && $diskonData->is_available) {
                $diskonData->increment('sudah_digunakan');
            }

            if ($jamaah->id_keluarga) {
                $keluargaService = new \App\Services\KeluargaService();
                $keluargaService->recalculateKeluarga($jamaah->id_keluarga);
            }

            return $jamaah->fresh();
        });
    }

    // ==========================================
    // UPDATE
    // ==========================================
    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $jamaah = $this->getById($id);

            $hargaProdukLama   = (int) $jamaah->harga_produk;
            $produkLama        = $jamaah->produk_paket;
            $totalTagihanLama  = (int) $jamaah->total_tagihan_setelah_diskon;

            $kota = KotaAsal::where('nama_kota', $data['kota_asal'] ?? null)->first();
            if ($kota) {
                $data['pulau'] = $kota->pulau;
                $data['bandara_keberangkatan'] = $kota->bandara_terdekat;
            }

            $data['agent_name'] = $data['agent_name'] ?? null;
            $data['fee_agent'] = (int) ($data['fee_agent'] ?? 0);

            $data['is_pembuatan_passport'] = (bool) ($data['is_pembuatan_passport'] ?? false);
            $data['pendampingan_fee'] = (int) ($data['pendampingan_fee'] ?? 0);
            $data['pendampingan_fee_petugas'] = (int) ($data['pendampingan_fee_petugas'] ?? 0);

            if (!$data['is_pembuatan_passport']) {
                $data['pendampingan_fee_petugas'] = 0;
            }

            $data['status_kawin'] = $data['status_kawin'] ?? null;
            $data['provinsi'] = $data['provinsi'] ?? null;

            $diskonData = null;
            $nilaiDiskon = 0;
            if (!empty($data['id_diskon'])) {
                $diskonData = Diskon::find($data['id_diskon']);
                if ($diskonData && $diskonData->is_available) {
                    $nilaiDiskon = $diskonData->nilai_diskon;
                }
            }

            $data['total_dibayar'] = (int) ($data['total_dibayar'] ?? $jamaah->total_dibayar);

            if ($jamaah->id_diskon && $jamaah->id_diskon != ($data['id_diskon'] ?? null)) {
                $oldDiskon = Diskon::find($jamaah->id_diskon);
                if ($oldDiskon) $oldDiskon->decrement('sudah_digunakan');
            }
            if ($diskonData && $diskonData->is_available && $jamaah->id_diskon != ($data['id_diskon'] ?? null)) {
                $diskonData->increment('sudah_digunakan');
            }

            $keberangkatanData = $data['keberangkatan_data'] ?? [];
            unset($data['keberangkatan_data']);

            $upgradeHotels = $data['upgrade_hotels'] ?? [];
            unset($data['upgrade_hotels']);

            $this->validateKuota($keberangkatanData, $id);

            if (!empty($keberangkatanData)) {
                $first = $keberangkatanData[0];
                $keberangkatanId = $first['id_produk_keberangkatan'] ?? null;
                if ($keberangkatanId) {
                    $keberangkatanFirst = ProdukKeberangkatan::find($keberangkatanId);
                    if ($keberangkatanFirst) {
                        $data['bulan_keberangkatan'] = (int) $keberangkatanFirst->bulan;
                        $data['tahun_keberangkatan'] = (int) $keberangkatanFirst->tahun;
                        $data['bulan_harga'] = !empty($first['bulan_harga'])
                            ? (int) $first['bulan_harga']
                            : (int) $keberangkatanFirst->bulan;
                        $data['tahun_harga'] = !empty($first['tahun_harga'])
                            ? (int) $first['tahun_harga']
                            : (int) $keberangkatanFirst->tahun;
                    }
                }
            }

            $hargaProduk = 0;
            if (!empty($keberangkatanData)) {
                $hargaProduk = (int) ($keberangkatanData[0]['harga'] ?? 0);
            }

            $totalUpgrade = 0;
            foreach ($upgradeHotels as $up) {
                $hargaPerPax = (int) ($up['harga_per_pax'] ?? 0);
                $jumlahPax   = (int) ($up['jumlah_pax'] ?? 1);
                $totalUpgrade += $hargaPerPax * $jumlahPax;
            }

            $passportFee = $data['pendampingan_fee'] + $data['pendampingan_fee_petugas'];
            $totalTagihanKotor = $hargaProduk + $passportFee + $totalUpgrade;
            $totalTagihanSetelahDiskon = max(0, $totalTagihanKotor - $nilaiDiskon);

            $data['total_tagihan_sebelum_diskon'] = $totalTagihanKotor;
            $data['nilai_diskon'] = $nilaiDiskon;
            $data['total_diskon'] = $nilaiDiskon;
            $data['total_tagihan_setelah_diskon'] = $totalTagihanSetelahDiskon;

            $totalDibayar = (int) $data['total_dibayar'];
            $totalRefund  = (int) ($jamaah->total_refund ?? 0);

            $sisa = max(0, $totalTagihanSetelahDiskon - $totalDibayar);
            $kelebihan = max(0, $totalDibayar - $totalTagihanSetelahDiskon);

            $data['sisa_tagihan'] = $sisa;
            $data['sisa_kelebihan_bayar'] = max(0, $kelebihan - $totalRefund);

            if ($sisa <= 0) {
                $data['status_pembayaran'] = 'Lunas';
            } else {
                $data['status_pembayaran'] = $this->determinePaymentStatus($totalDibayar, $totalTagihanSetelahDiskon);
            }

            $jamaah->update($data);

            $this->saveUpgradeHotels($jamaah->id_jamaah, $upgradeHotels);

            $produkBaru = $data['produk_paket'] ?? $produkLama;
            $hargaBerubah = ($hargaProduk !== $hargaProdukLama) || ($produkBaru !== $produkLama);

            if (!empty($keberangkatanData)) {
                $pivotData = [];
                foreach ($keberangkatanData as $item) {
                    $keberangkatanId = $item['id_produk_keberangkatan'] ?? null;
                    if (!$keberangkatanId) continue;

                    $keberangkatan = ProdukKeberangkatan::find($keberangkatanId);
                    if (!$keberangkatan) continue;

                    $bulanHarga = !empty($item['bulan_harga']) ? (int) $item['bulan_harga'] : (int) $keberangkatan->bulan;
                    $tahunHarga = !empty($item['tahun_harga']) ? (int) $item['tahun_harga'] : (int) $keberangkatan->tahun;

                    $pivotData[$keberangkatanId] = [
                        'id_produk_harga_bulanan' => !empty($item['id_produk_harga_bulanan']) ? $item['id_produk_harga_bulanan'] : null,
                        'bulan_keberangkatan' => (int) $keberangkatan->bulan,
                        'tahun_keberangkatan' => (int) $keberangkatan->tahun,
                        'bulan_harga' => $bulanHarga,
                        'tahun_harga' => $tahunHarga,
                        'harga' => (int) ($item['harga'] ?? 0),
                    ];
                }
                if (!empty($pivotData)) {
                    $jamaah->keberangkatan()->sync($pivotData);
                } else {
                    $jamaah->keberangkatan()->detach();
                }
            } else {
                if ($hargaBerubah && $jamaah->keberangkatan->isNotEmpty()) {
                    $existingPivot = [];
                    foreach ($jamaah->keberangkatan as $keb) {
                        $existingPivot[$keb->id] = [
                            'id_produk_harga_bulanan' => $keb->pivot->id_produk_harga_bulanan,
                            'bulan_keberangkatan' => $keb->pivot->bulan_keberangkatan,
                            'tahun_keberangkatan' => $keb->pivot->tahun_keberangkatan,
                            'bulan_harga' => $keb->pivot->bulan_harga,
                            'tahun_harga' => $keb->pivot->tahun_harga,
                            'harga' => (int) $hargaProduk,
                        ];
                    }
                    $jamaah->keberangkatan()->sync($existingPivot);
                }
            }

            if ($hargaBerubah) {
                $this->logPerubahanProduk($jamaah, [
                    'produk_lama'   => $produkLama,
                    'produk_baru'   => $produkBaru,
                    'harga_lama'    => $hargaProdukLama,
                    'harga_baru'    => $hargaProduk,
                    'tagihan_lama'  => $totalTagihanLama,
                    'tagihan_baru'  => $totalTagihanSetelahDiskon,
                    'dibayar'       => $totalDibayar,
                    'selisih'       => $totalDibayar - $totalTagihanSetelahDiskon,
                    'kelebihan'     => $kelebihan,
                ]);
            }

            if ($jamaah->id_keluarga) {
                $keluargaService = new \App\Services\KeluargaService();
                $keluargaService->recalculateKeluarga($jamaah->id_keluarga);
            }

            return $jamaah->fresh();
        });
    }

    // ==========================================
    // SAVE UPGRADE HOTELS (PER PAX)
    // ==========================================
    private function saveUpgradeHotels($idJamaah, array $upgradeHotels)
    {
        JamaahUpgradeHotel::where('id_jamaah', $idJamaah)->delete();

        foreach ($upgradeHotels as $item) {
            $idHotel = $item['id_hotel'] ?? null;
            if (!$idHotel) continue;

            $hargaPerPax = (int) ($item['harga_per_pax'] ?? 0);
            $jumlahPax   = (int) ($item['jumlah_pax'] ?? 1);
            $totalHarga  = $hargaPerPax * $jumlahPax;

            JamaahUpgradeHotel::create([
                'id_jamaah'       => $idJamaah,
                'id_keluarga'     => null,
                'id_hotel'        => $idHotel,
                'id_kamar'        => $item['id_kamar'] ?? null,
                'tipe_kamar'      => $item['tipe_kamar'] ?? null,
                'harga_per_pax'   => $hargaPerPax,
                'jumlah_pax'      => $jumlahPax,
                'total_harga'     => $totalHarga,
                'jumlah_kamar'    => $jumlahPax,
                'durasi_menginap' => 1,
                'harga_per_malam' => 0,
                'catatan'         => $item['catatan'] ?? null,
            ]);
        }
    }

    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $jamaah = $this->getById($id);

            if ($jamaah->id_diskon) {
                $diskon = Diskon::find($jamaah->id_diskon);
                if ($diskon) $diskon->decrement('sudah_digunakan');
            }

            JamaahUpgradeHotel::where('id_jamaah', $id)->delete();

            $keluargaId = $jamaah->id_keluarga;
            $nama = $jamaah->nama_lengkap;
            $jamaah->delete();

            if ($keluargaId) {
                $keluargaService = new \App\Services\KeluargaService();
                $keluargaService->recalculateKeluarga($keluargaId);
            }

            return $nama;
        });
    }

    // ==========================================
    // LOG PERUBAHAN PRODUK / HARGA
    // ==========================================
    private function logPerubahanProduk(Jamaah $jamaah, array $info)
    {
        $dibayar   = (int) $info['dibayar'];
        $tagihan   = (int) $info['tagihan_baru'];
        $selisih   = (int) $info['selisih'];
        $kelebihan = (int) $info['kelebihan'];

        if ($selisih > 0) {
            $status = 'KELEBIHAN BAYAR';
            $pesan  = 'Ada kelebihan bayar sebesar Rp ' . number_format($kelebihan, 0, ',', '.') . ' — bisa diproses refund.';
        } elseif ($selisih < 0) {
            $status = 'SISA TAGIHAN';
            $pesan  = 'Sisa tagihan sebesar Rp ' . number_format(abs($selisih), 0, ',', '.') . '.';
        } else {
            $status = 'PAS';
            $pesan  = 'Pembayaran pas dengan tagihan baru (Lunas).';
        }

        $keterangan = sprintf(
            '[PINDAH PRODUK] %s → %s. Harga: Rp %s → Rp %s. Tagihan: Rp %s → Rp %s. Dibayar: Rp %s. Status: %s. %s',
            $info['produk_lama'] ?? '-',
            $info['produk_baru'] ?? '-',
            number_format((int) $info['harga_lama'], 0, ',', '.'),
            number_format((int) $info['harga_baru'], 0, ',', '.'),
            number_format((int) $info['tagihan_lama'], 0, ',', '.'),
            number_format($tagihan, 0, ',', '.'),
            number_format($dibayar, 0, ',', '.'),
            $status,
            $pesan
        );

        Log::info($keterangan, [
            'id_jamaah' => $jamaah->id_jamaah,
            'info'      => $info,
        ]);
    }

    // ==========================================
    // PROSES REFUND
    // ==========================================
    public function prosesRefund($jamaahId, array $data)
    {
        return DB::transaction(function () use ($jamaahId, $data) {
            $jamaah = $this->getById($jamaahId);

            $jumlahRefund = (int) ($data['jumlah_refund'] ?? 0);
            $maxRefund    = (int) $jamaah->sisa_kelebihan_bayar;

            if ($jumlahRefund <= 0) {
                throw new \Exception('Jumlah refund harus lebih dari 0.');
            }
            if ($jumlahRefund > $maxRefund) {
                throw new \Exception('Jumlah refund melebihi sisa kelebihan bayar. Maksimal: Rp ' . number_format($maxRefund, 0, ',', '.'));
            }

            $jenisRefund = JenisPembayaran::byKode('REFUND')->first();
            if (!$jenisRefund) {
                $jenisRefund = JenisPembayaran::create([
                    'nama'       => 'Refund',
                    'keterangan' => 'Pengembalian dana ke jamaah (kelebihan bayar / pindah produk)',
                ]);
            }

            TransaksiPembayaran::create([
                'id_jamaah'             => $jamaahId,
                'id_metode_pembayaran'  => $data['id_metode_pembayaran'],
                'id_jenis_transaksi'    => null,
                'id_jenis_pembayaran'   => $jenisRefund->id_jenis_pembayaran,
                'tanggal_transaksi'     => $data['tanggal_transaksi'],
                'jumlah_bayar'          => $jumlahRefund,
                'jenis_mutasi'          => 'keluar',
                'bukti_pembayaran'      => $data['bukti_pembayaran'] ?? null,
                'keterangan'            => $data['keterangan'] ?? $data['keterangan_refund'] ?? null,
                'created_by'            => Auth::user()->name ?? 'System',
            ]);

            $totalRefundBaru = (int) ($jamaah->total_refund ?? 0) + $jumlahRefund;
            $kelebihanBaru   = max(0, (int) $jamaah->total_dibayar - (int) $jamaah->total_tagihan_setelah_diskon);

            $jamaah->update([
                'total_refund'          => $totalRefundBaru,
                'sisa_kelebihan_bayar'  => max(0, $kelebihanBaru - $totalRefundBaru),
            ]);

            if ($jamaah->id_keluarga) {
                $keluargaService = new \App\Services\KeluargaService();
                $keluargaService->recalculateKeluarga($jamaah->id_keluarga);
            }

            return true;
        });
    }

    // ==========================================
    // FLOW: Produk -> Bulan -> Periode Harga -> Kota -> Harga
    // ==========================================

    public function flowGetProduk()
    {
        return ProdukPaket::query()
            ->where('is_active', true)
            ->orderBy('nama_produk')
            ->get(['id_produk', 'nama_produk', 'durasi_hari', 'kategori']);
    }

    public function flowGetBulan(string $namaProduk): array
    {
        $produk = ProdukPaket::where('nama_produk', $namaProduk)->firstOrFail();

        $bulanNama = [
            1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
            7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember',
        ];

        return ProdukKeberangkatan::query()
            ->where('produk_paket_id', $produk->id_produk)
            ->where('is_active', true)
            ->orderBy('tahun')->orderBy('bulan')
            ->get()
            ->map(fn ($k) => [
                'id'    => (int) $k->id,
                'bulan' => (int) $k->bulan,
                'tahun' => (int) $k->tahun,
                'label' => $bulanNama[(int)$k->bulan] . ' ' . $k->tahun,
            ])->toArray();
    }

    public function flowGetPeriodeHarga(int $keberangkatanId): array
    {
        $bulanNama = [
            1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
            7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember',
        ];

        return ProdukHargaBulanan::query()
            ->where('keberangkatan_id', $keberangkatanId)
            ->where('is_active', true)
            ->select('bulan', 'tahun')
            ->distinct()
            ->orderBy('tahun')->orderBy('bulan')
            ->get()
            ->map(fn ($r) => [
                'bulan' => (int) $r->bulan,
                'tahun' => (int) $r->tahun,
                'label' => $bulanNama[(int)$r->bulan] . ' ' . $r->tahun,
            ])->toArray();
    }

    public function flowGetKota(int $keberangkatanId, ?int $bulanHarga = null, ?int $tahunHarga = null): array
    {
        $query = ProdukHargaBulanan::query()
            ->where('keberangkatan_id', $keberangkatanId)
            ->where('is_active', true);

        if ($bulanHarga && $tahunHarga) {
            $query->where('bulan', $bulanHarga)->where('tahun', $tahunHarga);
        }

        $kotaIds = $query->pluck('kota_asal_id')->unique()->values()->toArray();

        if (empty($kotaIds)) {
            return [];
        }

        return KotaAsal::query()
            ->whereIn('id_kota', $kotaIds)
            ->orderBy('nama_kota')
            ->get(['id_kota', 'nama_kota', 'pulau', 'bandara_terdekat', 'provinsi'])
            ->map(fn ($k) => [
                'id_kota'   => (int) $k->id_kota,
                'nama_kota' => $k->nama_kota,
                'pulau'     => $k->pulau,
                'bandara'   => $k->bandara_terdekat,
                'provinsi'  => $k->provinsi,
            ])->toArray();
    }

    public function flowGetHarga(int $keberangkatanId, int $kotaAsalId, ?int $bulanHarga = null, ?int $tahunHarga = null): array
    {
        $keberangkatan = ProdukKeberangkatan::find($keberangkatanId);
        if (!$keberangkatan) {
            return ['success' => false, 'error' => 'Keberangkatan tidak ditemukan.'];
        }

        $kota = KotaAsal::find($kotaAsalId);
        if (!$kota) {
            return ['success' => false, 'error' => 'Kota asal tidak ditemukan.'];
        }

        $query = ProdukHargaBulanan::query()
            ->where('keberangkatan_id', $keberangkatanId)
            ->where('kota_asal_id', $kotaAsalId)
            ->where('is_active', true);

        if ($bulanHarga && $tahunHarga) {
            $query->where('bulan', $bulanHarga)->where('tahun', $tahunHarga);
        }

        $harga = $query->first();
        $sumber = 'pas_periode';

        if (!$harga) {
            $harga = ProdukHargaBulanan::query()
                ->where('keberangkatan_id', $keberangkatanId)
                ->where('kota_asal_id', $kotaAsalId)
                ->where('is_active', true)
                ->orderBy('tahun')->orderBy('bulan')
                ->first();
            $sumber = 'fallback';
        }

        if (!$harga) {
            return ['success' => false, 'error' => 'Tidak ada harga untuk kombinasi ini.'];
        }

        $terpakai = DB::table('jamaah_keberangkatans')
            ->where('id_produk_harga_bulanan', $harga->id)
            ->count();
        $sisaKuota = (int)$harga->kuota > 0 ? max(0, (int)$harga->kuota - $terpakai) : -1;

        $produk = ProdukPaket::find($keberangkatan->produk_paket_id);

        return [
            'success' => true,
            'sumber_harga' => $sumber,
            'produk' => $produk ? [
                'id_produk'   => (int) $produk->id_produk,
                'nama_produk' => $produk->nama_produk,
                'durasi_hari' => (int) ($produk->durasi_hari ?? 0),
            ] : null,
            'keberangkatan' => [
                'id'    => (int) $keberangkatan->id,
                'bulan' => (int) $keberangkatan->bulan,
                'tahun' => (int) $keberangkatan->tahun,
            ],
            'kota_asal' => [
                'id_kota'   => (int) $kota->id_kota,
                'nama_kota' => $kota->nama_kota,
                'pulau'     => $kota->pulau,
                'bandara'   => $kota->bandara_terdekat,
                'provinsi'  => $kota->provinsi,
            ],
            'harga_bulanan' => [
                'id'              => (int) $harga->id,
                'bulan'           => (int) $harga->bulan,
                'tahun'           => (int) $harga->tahun,
                'harga'           => (int) $harga->harga,
                'harga_formatted' => 'Rp ' . number_format((int)$harga->harga, 0, ',', '.'),
                'kuota'           => (int) $harga->kuota,
                'terpakai'        => $terpakai,
                'sisa_kuota'      => $sisaKuota,
                'is_full'         => (int)$harga->kuota > 0 && $terpakai >= (int)$harga->kuota,
                'is_unlimited'    => (int)$harga->kuota <= 0,
                'flyer'           => $harga->flyer ? asset('storage/' . $harga->flyer) : null,
            ],
        ];
    }

    // ==========================================
    // HELPERS UNTUK VIEW CREATE / EDIT
    // ==========================================

    public function getProdukPakets()
    {
        return ProdukPaket::query()
            ->where('is_active', true)
            ->orderBy('nama_produk')
            ->get(['id_produk', 'nama_produk', 'durasi_hari', 'kategori']);
    }

    public function getKotaAsals()
    {
        return KotaAsal::query()->orderBy('nama_kota')->get();
    }

    public function getDiskons()
    {
        return Diskon::query()->orderBy('nama_diskon')->get();
    }

    // ==========================================
    // HELPERS INTERNAL
    // ==========================================
    private function validateKuota(array $keberangkatanData, $excludeJamaahId = null)
    {
        foreach ($keberangkatanData as $item) {
            $idHarga = $item['id_produk_harga_bulanan'] ?? null;
            if (!$idHarga) continue;

            $harga = ProdukHargaBulanan::find($idHarga);
            if (!$harga || (int)$harga->kuota <= 0) continue;

            $query = DB::table('jamaah_keberangkatans')->where('id_produk_harga_bulanan', $idHarga);
            if ($excludeJamaahId) {
                $query->where('id_jamaah', '!=', $excludeJamaahId);
            }
            $terpakai = $query->count();

            if ($terpakai >= (int)$harga->kuota) {
                throw new \Exception('Kuota untuk harga bulanan yang dipilih sudah penuh.');
            }
        }
    }

    private function determinePaymentStatus(int $totalDibayar, int $totalTagihan): string
    {
        if ($totalDibayar <= 0) return 'Belum Bayar';
        if ($totalDibayar >= $totalTagihan) return 'Lunas';
        return 'DP';
    }

    private function generateIdKeberangkatan(string $kodeProduk): string
    {
        $prefix = strtoupper($kodeProduk) . '-' . date('Ym') . '-';
        $last = Jamaah::where('id_keberangkatan', 'like', $prefix . '%')
            ->orderBy('id_keberangkatan', 'desc')
            ->first();

        $number = 1;
        if ($last) {
            $parts = explode('-', $last->id_keberangkatan);
            $number = ((int) end($parts)) + 1;
        }

        return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}
