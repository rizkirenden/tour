<?php
// app/Services/KeluargaService.php

namespace App\Services;

use App\Models\Keluarga;
use App\Models\Jamaah;
use App\Models\JamaahUpgradeHotel;
use App\Models\ProdukPaket;
use App\Models\ProdukHargaBulanan;
use App\Models\ProdukKeberangkatan;
use App\Models\KotaAsal;
use App\Models\Diskon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KeluargaService
{
    // ==========================================
    // READ
    // ==========================================
   public function getAll(array $filters = [])
{
    $query = Keluarga::with([
        'jamaahs',
        'diskon',
        'upgradeHotels.hotel',
    ])->withCount('jamaahs');

    // Filter search (LIKE multi-kolom)
    if (!empty($filters['search'])) {
        $search = $filters['search'];
        $query->where(function ($q) use ($search) {
            $q->where('nama_keluarga', 'like', "%{$search}%")
              ->orWhere('kode_keluarga', 'like', "%{$search}%")
              ->orWhere('produk_paket', 'like', "%{$search}%")
              ->orWhere('agent', 'like', "%{$search}%");
        });
    }

    // Filter status pembayaran
    if (!empty($filters['status_pembayaran'])) {
        $query->where('status_pembayaran', $filters['status_pembayaran']);
    }

    // Filter produk paket
    if (!empty($filters['produk_paket'])) {
        $query->where('produk_paket', $filters['produk_paket']);
    }

    // Filter agent
    if (!empty($filters['agent'])) {
        if ($filters['agent'] === '__none__') {
            $query->where(function ($q) {
                $q->whereNull('agent')->orWhere('agent', '');
            });
        } else {
            $query->where('agent', $filters['agent']);
        }
    }

    // Filter bulan keberangkatan
    if (!empty($filters['bulan_keberangkatan'])) {
        $query->where('bulan_keberangkatan', $filters['bulan_keberangkatan']);
    }

    // Filter tahun keberangkatan
    if (!empty($filters['tahun_keberangkatan'])) {
        $query->where('tahun_keberangkatan', $filters['tahun_keberangkatan']);
    }

    // Filter jumlah jamaah
    if (!empty($filters['jumlah_jamaah'])) {
        switch ($filters['jumlah_jamaah']) {
            case '1':
                $query->has('jamaahs', '=', 1);
                break;
            case '2-3':
                $query->has('jamaahs', '>=', 2)->has('jamaahs', '<=', 3);
                break;
            case '4-6':
                $query->has('jamaahs', '>=', 4)->has('jamaahs', '<=', 6);
                break;
            case 'gt6':
                $query->has('jamaahs', '>', 6);
                break;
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

    return $query->orderBy('created_at', 'desc')->paginate(10);
}

public function getFilterOptions()
{
    return [
        'statusPembayaranList' => [
            ''            => 'Semua Status',
            'Belum Bayar' => 'Belum Bayar',
            'DP'          => 'DP',
            'Setoran'     => 'Setoran',
            'Lunas'       => 'Lunas',
        ],
        'produkPaketList' => $this->getProdukPaketDistinct(),
        'agentList'       => $this->getAgentDistinct(),
        'jumlahJamaahList' => [
            ''    => 'Semua Jumlah',
            '1'   => '1 Jamaah',
            '2-3' => '2–3 Jamaah',
            '4-6' => '4–6 Jamaah',
            'gt6' => '> 6 Jamaah',
        ],
        'hasKelebihanList' => [
            ''  => 'Semua',
            '1' => 'Ada Kelebihan',
            '0' => 'Tidak Ada',
        ],
    ];
}

private function getProdukPaketDistinct()
{
    $list = ['' => 'Semua Produk'];
    $produks = Keluarga::query()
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
    $agents = Keluarga::query()
        ->whereNotNull('agent')
        ->where('agent', '!=', '')
        ->distinct()
        ->orderBy('agent')
        ->pluck('agent');
    foreach ($agents as $a) {
        $list[$a] = $a;
    }
    return $list;
}

    public function getById($id)
    {
        return Keluarga::with([
            'jamaahs.diskon',
            'jamaahs.keberangkatan',
            'jamaahs.upgradeHotels.hotel',
            'jamaahs.upgradeHotels.kamar',
            'diskon',
            'upgradeHotels.hotel',
            'upgradeHotels.kamar',
        ])->findOrFail($id);
    }

    public function getByIdWithRelations($id)
    {
        return Keluarga::with([
            'jamaahs.diskon',
            'jamaahs.keberangkatan',
            'jamaahs.transaksis.metodePembayaran',
            'jamaahs.transaksis.jenisPembayaran',
            'jamaahs.upgradeHotels.hotel',
            'jamaahs.upgradeHotels.kamar',
            'diskon',
            'upgradeHotels.hotel',
            'upgradeHotels.kamar',
            'transaksis.metodePembayaran',
            'transaksis.jenisPembayaran',
            'transaksis.jenisTransaksi',
        ])->findOrFail($id);
    }

    // ==========================================
    // CREATE
    // ==========================================
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $jamaahsData = array_values($data['jamaahs'] ?? []);
            unset($data['jamaahs']);

            if (empty($data['kode_keluarga'])) {
                $data['kode_keluarga'] = $this->generateKodeKeluarga();
            }

            $diskonData = null;
            $nilaiDiskon = 0;
            if (!empty($data['id_diskon'])) {
                $diskonData = Diskon::find($data['id_diskon']);
                if ($diskonData && $diskonData->is_available) {
                    $nilaiDiskon = (int) $diskonData->nilai_diskon;
                }
            }

            $jumlahJamaah      = count($jamaahsData);
            $totalFeeAgent     = (int) ($data['fee_agent'] ?? 0);
            $feeAgentPerJamaah = $jumlahJamaah > 0 ? (int) round($totalFeeAgent / $jumlahJamaah) : 0;
            $diskonPerJamaah   = $jumlahJamaah > 0 ? (int) round($nilaiDiskon / $jumlahJamaah) : 0;

            $data['agent']        = $data['agent'] ?? null;
            $data['fee_agent']    = $totalFeeAgent;
            $data['id_diskon']    = $data['id_diskon'] ?? null;
            $data['nilai_diskon'] = $nilaiDiskon;

            // Upgrade hotel level keluarga (dibagi rata)
            [$totalUpgradeKeluarga, $upgradeKeluargaData] = $this->sumUpgrade($data['upgrade_hotels'] ?? []);
            unset($data['upgrade_hotels']);

            $data['total_dibayar']        = 0;
            $data['total_refund']         = 0;
            $data['sisa_kelebihan_bayar'] = 0;
            $data['status_pembayaran']    = 'Belum Bayar';

            $keluarga = Keluarga::create($data);

            $this->saveUpgradeHotelsKeluarga($keluarga->id_keluarga, $upgradeKeluargaData);

            foreach ($jamaahsData as $index => $jamaahData) {
                $jamaahData = $this->normalizeJamaahData(
                    $jamaahData, $data, $index, $feeAgentPerJamaah, $diskonPerJamaah,
                    $data['id_diskon'] ?? null, $nilaiDiskon, $totalUpgradeKeluarga, $jumlahJamaah
                );

                $upgradeHotelsJamaah = $jamaahData['upgrade_hotels'] ?? [];
                $keberangkatanData   = $jamaahData['keberangkatan_data'] ?? [];
                unset(
                    $jamaahData['upgrade_hotels'],
                    $jamaahData['keberangkatan_data'],
                    $jamaahData['harga'],
                    $jamaahData['id_produk_harga_bulanan'],
                    $jamaahData['id_produk_keberangkatan']
                );

                $jamaahData['id_keluarga'] = $keluarga->id_keluarga;
                $jamaah = Jamaah::create($jamaahData);

                $this->saveUpgradeHotelsJamaah($jamaah->id_jamaah, $upgradeHotelsJamaah);
                $this->saveKeberangkatanPivot($jamaah, $keberangkatanData);
            }

            $this->recalculateKeluarga($keluarga->id_keluarga);

            if ($diskonData && $diskonData->is_available) {
                $diskonData->increment('sudah_digunakan');
            }

            return $keluarga->fresh();
        });
    }

    // ==========================================
    // UPDATE
    // ==========================================
    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $keluarga = $this->getById($id);

            $jamaahsData = array_values($data['jamaahs'] ?? []);
            unset($data['jamaahs']);

            $diskonData = null;
            $nilaiDiskon = 0;
            if (!empty($data['id_diskon'])) {
                $diskonData = Diskon::find($data['id_diskon']);
                // diskon yang sudah dipakai keluarga ini tetap boleh dipertahankan
                if ($diskonData && ($diskonData->is_available || $keluarga->id_diskon == $data['id_diskon'])) {
                    $nilaiDiskon = (int) $diskonData->nilai_diskon;
                }
            }

            // Hitung pemakaian kuota diskon
            if ($keluarga->id_diskon && $keluarga->id_diskon != ($data['id_diskon'] ?? null)) {
                $oldDiskon = Diskon::find($keluarga->id_diskon);
                if ($oldDiskon) $oldDiskon->decrement('sudah_digunakan');
            }
            if ($diskonData && $diskonData->is_available && $keluarga->id_diskon != ($data['id_diskon'] ?? null)) {
                $diskonData->increment('sudah_digunakan');
            }

            $jumlahJamaah      = count($jamaahsData);
            $totalFeeAgent     = (int) ($data['fee_agent'] ?? 0);
            $feeAgentPerJamaah = $jumlahJamaah > 0 ? (int) round($totalFeeAgent / $jumlahJamaah) : 0;
            $diskonPerJamaah   = $jumlahJamaah > 0 ? (int) round($nilaiDiskon / $jumlahJamaah) : 0;

            $data['agent']        = $data['agent'] ?? null;
            $data['fee_agent']    = $totalFeeAgent;
            $data['id_diskon']    = $data['id_diskon'] ?? null;
            $data['nilai_diskon'] = $nilaiDiskon;

            [$totalUpgradeKeluarga, $upgradeKeluargaData] = $this->sumUpgrade($data['upgrade_hotels'] ?? []);
            unset($data['upgrade_hotels']);

            $keluarga->update($data);

            $this->saveUpgradeHotelsKeluarga($keluarga->id_keluarga, $upgradeKeluargaData);

            // Hapus jamaah lama yang tidak ada di payload
            $existingIds = array_filter(array_column($jamaahsData, 'id_jamaah'));
            Jamaah::where('id_keluarga', $keluarga->id_keluarga)
                ->when(!empty($existingIds), fn($q) => $q->whereNotIn('id_jamaah', $existingIds))
                ->delete();

            foreach ($jamaahsData as $index => $jamaahData) {
                $jamaahId = $jamaahData['id_jamaah'] ?? null;
                $existing = $jamaahId
                    ? Jamaah::where('id_keluarga', $keluarga->id_keluarga)->find($jamaahId)
                    : null;

                $jamaahData = $this->normalizeJamaahData(
                    $jamaahData, $data, $index, $feeAgentPerJamaah, $diskonPerJamaah,
                    $data['id_diskon'] ?? null, $nilaiDiskon, $totalUpgradeKeluarga, $jumlahJamaah,
                    $existing
                );

                $upgradeHotelsJamaah = $jamaahData['upgrade_hotels'] ?? [];
                $keberangkatanData   = $jamaahData['keberangkatan_data'] ?? [];
                unset(
                    $jamaahData['upgrade_hotels'],
                    $jamaahData['keberangkatan_data'],
                    $jamaahData['id_jamaah'],
                    $jamaahData['harga'],
                    $jamaahData['id_produk_harga_bulanan'],
                    $jamaahData['id_produk_keberangkatan']
                );

                $jamaahData['id_keluarga'] = $keluarga->id_keluarga;

                if ($existing) {
                    $existing->update($jamaahData);
                    $jamaah = $existing;
                } else {
                    $jamaah = Jamaah::create($jamaahData);
                }

                // selalu dipanggil (hapus + simpan ulang) supaya upgrade yang di-uncheck ikut terhapus
                $this->saveUpgradeHotelsJamaah($jamaah->id_jamaah, $upgradeHotelsJamaah);
                $this->saveKeberangkatanPivot($jamaah, $keberangkatanData);
            }

            $this->recalculateKeluarga($keluarga->id_keluarga);

            return $keluarga->fresh();
        });
    }

    // ==========================================
    // DELETE
    // ==========================================
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $keluarga = $this->getById($id);

            if ($keluarga->id_diskon) {
                $diskon = Diskon::find($keluarga->id_diskon);
                if ($diskon) $diskon->decrement('sudah_digunakan');
            }

            foreach ($keluarga->jamaahs as $jamaah) {
                foreach (['file_ktp_kk', 'file_vaksin', 'file_visa', 'file_paspor'] as $field) {
                    if ($jamaah->$field && Storage::disk('public')->exists($jamaah->$field)) {
                        Storage::disk('public')->delete($jamaah->$field);
                    }
                }
                JamaahUpgradeHotel::where('id_jamaah', $jamaah->id_jamaah)->delete();
                $jamaah->delete();
            }

            JamaahUpgradeHotel::where('id_keluarga', $keluarga->id_keluarga)->delete();

            $nama = $keluarga->nama_keluarga;
            $keluarga->delete();

            return $nama;
        });
    }

    // ==========================================
    // RECALCULATE KELUARGA
    // (sebelumnya menulis ke kolom 'total_tagihan' yang tidak ada di $fillable
    //  sehingga tagihan keluarga selalu 0)
    // ==========================================
    public function recalculateKeluarga($idKeluarga)
    {
        $keluarga = Keluarga::with(['jamaahs', 'upgradeHotels'])->find($idKeluarga);
        if (!$keluarga) return;

        $sebelum = $diskon = $setelah = $dibayar = $refund = 0;

        foreach ($keluarga->jamaahs as $jamaah) {
            $sebelum += (int) $jamaah->total_tagihan_sebelum_diskon;
            $diskon  += (int) $jamaah->total_diskon;
            $setelah += (int) $jamaah->total_tagihan_setelah_diskon;
            $dibayar += (int) $jamaah->total_dibayar;
            $refund  += (int) $jamaah->total_refund;
        }

        $sisa      = max(0, $setelah - $dibayar);
        $kelebihan = max(0, $dibayar - $setelah);

        $status = 'Belum Bayar';
        if ($setelah > 0 && $sisa <= 0) {
            $status = 'Lunas';
        } elseif ($dibayar > 0) {
            $status = 'DP';
        }

        $keluarga->update([
            'total_tagihan_sebelum_diskon' => $sebelum,
            'total_diskon'                 => $diskon,
            'total_tagihan_setelah_diskon' => $setelah,
            'total_dibayar'                => $dibayar,
            'total_refund'                 => $refund,
            'sisa_tagihan'                 => $sisa,
            'sisa_kelebihan_bayar'         => max(0, $kelebihan - $refund),
            'status_pembayaran'            => $status,
        ]);
    }

    // ==========================================
    // HELPERS
    // ==========================================
    private function sumUpgrade(array $upgrades): array
    {
        $total = 0;
        $list = [];
        foreach ($upgrades as $up) {
            $hargaPerPax = (int) ($up['harga_per_pax'] ?? 0);
            $jumlahPax   = (int) ($up['jumlah_pax'] ?? 1);
            $total += $hargaPerPax * $jumlahPax;
            $list[] = $up;
        }
        return [$total, $list];
    }

    private function normalizeJamaahData(
        array $jamaahData,
        array $keluargaData,
        int $index,
        int $feeAgentPerJamaah,
        int $diskonPerJamaah,
        $idDiskon,
        int $nilaiDiskon,
        int $totalUpgradeKeluarga,
        int $jumlahJamaah,
        ?Jamaah $existing = null
    ): array {
        $jamaahData['is_kepala_keluarga'] = ($index === 0) || !empty($jamaahData['is_kepala_keluarga']);
        $jamaahData['hubungan_keluarga']  = $jamaahData['hubungan_keluarga'] ?? null;

        // Default produk / agent / diskon dari level keluarga
        $jamaahData['produk_paket'] = $jamaahData['produk_paket'] ?? ($keluargaData['produk_paket'] ?? null);
        $jamaahData['agent_name']   = $jamaahData['agent_name'] ?? ($keluargaData['agent'] ?? null);
        $jamaahData['fee_agent']    = $feeAgentPerJamaah;
        $jamaahData['id_diskon']    = $idDiskon;
        $jamaahData['nilai_diskon'] = $diskonPerJamaah;
        $jamaahData['total_diskon'] = $diskonPerJamaah;

        // ===== KOTA ASAL (form kirim id_kota -> simpan nama) =====
        $kotaAsalRaw = $jamaahData['kota_asal'] ?? null;
        $kota = null;
        if ($kotaAsalRaw) {
            $kota = is_numeric($kotaAsalRaw)
                ? KotaAsal::find((int) $kotaAsalRaw)
                : KotaAsal::where('nama_kota', $kotaAsalRaw)->first();
        }
        if ($kota) {
            $jamaahData['kota_asal'] = $kota->nama_kota;
            $jamaahData['pulau'] = $kota->pulau;
            $jamaahData['bandara_keberangkatan'] = $kota->bandara_terdekat;
        }

        // ===== PASSPORT =====
        $jamaahData['is_pembuatan_passport'] = (bool) ($jamaahData['is_pembuatan_passport'] ?? false);
        $jamaahData['pendampingan_fee'] = (int) ($jamaahData['pendampingan_fee'] ?? 0);
        $jamaahData['pendampingan_fee_petugas'] = (int) ($jamaahData['pendampingan_fee_petugas'] ?? 0);
        if (!$jamaahData['is_pembuatan_passport']) {
            $jamaahData['pendampingan_fee_petugas'] = 0;
        }

        // ===== ID KEBERANGKATAN =====
        $idKeberangkatan = $jamaahData['id_keberangkatan']
            ?? $jamaahData['id_produk_keberangkatan']
            ?? $keluargaData['id_produk_keberangkatan']
            ?? null;
        $jamaahData['id_keberangkatan'] = $idKeberangkatan;

        if (empty($jamaahData['bulan_keberangkatan']) && !empty($keluargaData['bulan_keberangkatan'])) {
            $jamaahData['bulan_keberangkatan'] = $keluargaData['bulan_keberangkatan'];
            $jamaahData['tahun_keberangkatan'] = $keluargaData['tahun_keberangkatan'] ?? null;
        }

        // ===== HARGA PRODUK (diambil dari DB, bukan dipercaya dari form) =====
        $hargaBulanan = !empty($jamaahData['id_produk_harga_bulanan'])
            ? ProdukHargaBulanan::find($jamaahData['id_produk_harga_bulanan'])
            : null;

        $hargaProduk = $hargaBulanan ? (int) $hargaBulanan->harga : (int) ($jamaahData['harga'] ?? 0);

        // Fallback untuk jamaah lama (edit): pakai harga yang sudah tersimpan di pivot
        if ($hargaProduk <= 0 && $existing) {
            $pivot = $existing->keberangkatan->first()?->pivot;
            $hargaProduk = (int) ($pivot->harga ?? 0);
            if ($hargaProduk > 0) {
                $jamaahData['id_produk_harga_bulanan'] = $jamaahData['id_produk_harga_bulanan'] ?? ($pivot->id_produk_harga_bulanan ?? null);
                $jamaahData['bulan_harga'] = $jamaahData['bulan_harga'] ?? ($pivot->bulan_harga ?? null);
                $jamaahData['tahun_harga'] = $jamaahData['tahun_harga'] ?? ($pivot->tahun_harga ?? null);
            }
        }

        if ($hargaProduk <= 0) {
            throw new \RuntimeException(
                'Harga produk untuk jamaah #' . ($index + 1) . ' belum terisi. Pilih ulang Kota Asal agar harga termuat.'
            );
        }

        $jamaahData['bulan_harga'] = $hargaBulanan->bulan ?? ($jamaahData['bulan_harga'] ?? $keluargaData['bulan_harga'] ?? null);
        $jamaahData['tahun_harga'] = $hargaBulanan->tahun ?? ($jamaahData['tahun_harga'] ?? $keluargaData['tahun_harga'] ?? null);

        $jamaahData['keberangkatan_data'] = $idKeberangkatan ? [[
            'id_produk_keberangkatan' => $idKeberangkatan,
            'id_produk_harga_bulanan' => $jamaahData['id_produk_harga_bulanan'] ?? null,
            'harga'                   => $hargaProduk,
            'bulan_harga'             => $jamaahData['bulan_harga'],
            'tahun_harga'             => $jamaahData['tahun_harga'],
        ]] : [];

        // ===== UPGRADE (share keluarga + personal) =====
        $upgradeShare = $jumlahJamaah > 0 ? (int) round($totalUpgradeKeluarga / $jumlahJamaah) : 0;
        $upgradePersonal = 0;
        foreach (($jamaahData['upgrade_hotels'] ?? []) as $up) {
            $upgradePersonal += (int) ($up['harga_per_pax'] ?? 0) * (int) ($up['jumlah_pax'] ?? 1);
        }

        $passportFee = $jamaahData['pendampingan_fee'] + $jamaahData['pendampingan_fee_petugas'];
        $totalTagihanKotor = $hargaProduk + $passportFee + $upgradeShare + $upgradePersonal;
        $totalTagihanSetelahDiskon = max(0, $totalTagihanKotor - $diskonPerJamaah);

        $jamaahData['total_tagihan_sebelum_diskon'] = $totalTagihanKotor;
        $jamaahData['total_tagihan_setelah_diskon'] = $totalTagihanSetelahDiskon;

        // Pembayaran jamaah lama dipertahankan (tidak di-reset saat edit)
        $totalDibayar = $existing ? (int) $existing->total_dibayar : 0;
        $totalRefund  = $existing ? (int) $existing->total_refund : 0;

        $jamaahData['total_dibayar'] = $totalDibayar;
        $jamaahData['total_refund']  = $totalRefund;
        $jamaahData['sisa_tagihan']  = max(0, $totalTagihanSetelahDiskon - $totalDibayar);
        $jamaahData['sisa_kelebihan_bayar'] = max(0, $totalDibayar - $totalTagihanSetelahDiskon - $totalRefund);

        if ($totalTagihanSetelahDiskon > 0 && $jamaahData['sisa_tagihan'] <= 0) {
            $jamaahData['status_pembayaran'] = 'Lunas';
        } elseif ($totalDibayar <= 0) {
            $jamaahData['status_pembayaran'] = 'Belum Bayar';
        } else {
            $jamaahData['status_pembayaran'] = 'DP';
        }

        return $jamaahData;
    }

    private function saveKeberangkatanPivot(Jamaah $jamaah, array $keberangkatanData): void
    {
        if (empty($keberangkatanData)) return;

        $pivotData = [];
        foreach ($keberangkatanData as $item) {
            $keberangkatanId = $item['id_produk_keberangkatan'] ?? null;
            if (!$keberangkatanId) continue;

            $keberangkatan = ProdukKeberangkatan::find($keberangkatanId);
            if (!$keberangkatan) continue;

            $pivotData[$keberangkatanId] = [
                'id_produk_harga_bulanan' => !empty($item['id_produk_harga_bulanan']) ? $item['id_produk_harga_bulanan'] : null,
                'bulan_keberangkatan' => (int) $keberangkatan->bulan,
                'tahun_keberangkatan' => (int) $keberangkatan->tahun,
                'bulan_harga' => !empty($item['bulan_harga']) ? (int) $item['bulan_harga'] : (int) $keberangkatan->bulan,
                'tahun_harga' => !empty($item['tahun_harga']) ? (int) $item['tahun_harga'] : (int) $keberangkatan->tahun,
                'harga' => (int) ($item['harga'] ?? 0),
            ];
        }
        if (!empty($pivotData)) {
            $jamaah->keberangkatan()->sync($pivotData);
        }
    }

    private function saveUpgradeHotelsKeluarga($idKeluarga, array $upgradeHotels): void
    {
        JamaahUpgradeHotel::where('id_keluarga', $idKeluarga)->whereNull('id_jamaah')->delete();

        foreach ($upgradeHotels as $item) {
            $idHotel = $item['id_hotel'] ?? null;
            if (!$idHotel) continue;

            $hargaPerPax = (int) ($item['harga_per_pax'] ?? 0);
            $jumlahPax   = (int) ($item['jumlah_pax'] ?? 1);

            JamaahUpgradeHotel::create([
                'id_jamaah'       => null,
                'id_keluarga'     => $idKeluarga,
                'id_hotel'        => $idHotel,
                'id_kamar'        => $item['id_kamar'] ?? null,
                'tipe_kamar'      => $item['tipe_kamar'] ?? null,
                'harga_per_pax'   => $hargaPerPax,
                'jumlah_pax'      => $jumlahPax,
                'total_harga'     => $hargaPerPax * $jumlahPax,
                'jumlah_kamar'    => $jumlahPax,
                'durasi_menginap' => 1,
                'harga_per_malam' => 0,
                'catatan'         => $item['catatan'] ?? null,
            ]);
        }
    }

    private function saveUpgradeHotelsJamaah($idJamaah, array $upgradeHotels): void
    {
        JamaahUpgradeHotel::where('id_jamaah', $idJamaah)->delete();

        foreach ($upgradeHotels as $item) {
            $idHotel = $item['id_hotel'] ?? null;
            if (!$idHotel) continue;

            $hargaPerPax = (int) ($item['harga_per_pax'] ?? 0);
            $jumlahPax   = (int) ($item['jumlah_pax'] ?? 1);

            JamaahUpgradeHotel::create([
                'id_jamaah'       => $idJamaah,
                'id_keluarga'     => null,
                'id_hotel'        => $idHotel,
                'id_kamar'        => $item['id_kamar'] ?? null,
                'tipe_kamar'      => $item['tipe_kamar'] ?? null,
                'harga_per_pax'   => $hargaPerPax,
                'jumlah_pax'      => $jumlahPax,
                'total_harga'     => $hargaPerPax * $jumlahPax,
                'jumlah_kamar'    => $jumlahPax,
                'durasi_menginap' => 1,
                'harga_per_malam' => 0,
                'catatan'         => $item['catatan'] ?? null,
            ]);
        }
    }

    private function generateKodeKeluarga(): string
    {
        $prefix = 'KLG-' . date('Ym') . '-';
        $last = Keluarga::where('kode_keluarga', 'like', $prefix . '%')
            ->orderBy('kode_keluarga', 'desc')
            ->first();

        $number = 1;
        if ($last) {
            $parts = explode('-', $last->kode_keluarga);
            $number = ((int) end($parts)) + 1;
        }

        return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
    }

    // ==========================================
    // FLOW: Produk -> Bulan -> Periode Harga -> Kota -> Harga
    // ==========================================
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
}
