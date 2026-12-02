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
use Illuminate\Support\Facades\Log;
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

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nama_keluarga', 'like', "%{$search}%")
                    ->orWhere('kode_keluarga', 'like', "%{$search}%")
                    ->orWhere('produk_paket', 'like', "%{$search}%")
                    ->orWhere('agent', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status_pembayaran'])) {
            $query->where('status_pembayaran', $filters['status_pembayaran']);
        }

        if (!empty($filters['produk_paket'])) {
            $query->where('produk_paket', $filters['produk_paket']);
        }

        return $query->orderBy('created_at', 'desc')->paginate(10);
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
            $jamaahsData = $data['jamaahs'] ?? [];
            unset($data['jamaahs']);

            // Generate kode keluarga
            if (empty($data['kode_keluarga'])) {
                $data['kode_keluarga'] = $this->generateKodeKeluarga();
            }

            $diskonData = null;
            $nilaiDiskon = 0;
            if (!empty($data['id_diskon'])) {
                $diskonData = Diskon::find($data['id_diskon']);
                if ($diskonData && $diskonData->is_available) {
                    $nilaiDiskon = $diskonData->nilai_diskon;
                }
            }

            $jumlahJamaah = count($jamaahsData);
            $totalFeeAgent = (int) ($data['fee_agent'] ?? 0);
            $feeAgentPerJamaah = $jumlahJamaah > 0 ? (int) round($totalFeeAgent / $jumlahJamaah) : 0;
            $diskonPerJamaah = $jumlahJamaah > 0 ? (int) round($nilaiDiskon / $jumlahJamaah) : 0;

            $data['jumlah_jamaah'] = $jumlahJamaah;
            $data['agent'] = $data['agent'] ?? null;
            $data['fee_agent'] = $totalFeeAgent;
            $data['fee_agent_per_jamaah'] = $feeAgentPerJamaah;
            $data['id_diskon'] = $data['id_diskon'] ?? null;
            $data['nilai_diskon'] = $nilaiDiskon;
            $data['diskon_per_jamaah'] = $diskonPerJamaah;

            // Total upgrade keluarga (dibagi rata)
            $totalUpgradeKeluarga = 0;
            $upgradeKeluargaData = [];
            foreach (($data['upgrade_hotels'] ?? []) as $up) {
                $hargaPerPax = (int) ($up['harga_per_pax'] ?? 0);
                $jumlahPax   = (int) ($up['jumlah_pax'] ?? 1);
                $totalUpgradeKeluarga += $hargaPerPax * $jumlahPax;
                $upgradeKeluargaData[] = $up;
            }
            unset($data['upgrade_hotels']);

            $data['total_upgrade_hotel'] = $totalUpgradeKeluarga;
            $data['upgrade_hotel_per_jamaah'] = $jumlahJamaah > 0
                ? (int) round($totalUpgradeKeluarga / $jumlahJamaah)
                : 0;

            // Total tagihan awal
            $data['total_dibayar'] = (int) ($data['total_dibayar'] ?? 0);
            $data['total_refund'] = 0;
            $data['total_tagihan'] = 0;
            $data['sisa_tagihan'] = 0;
            $data['sisa_kelebihan_bayar'] = 0;
            $data['status_pembayaran'] = 'Belum Bayar';

            $keluarga = Keluarga::create($data);

            // Simpan upgrade hotel level keluarga
            $this->saveUpgradeHotelsKeluarga($keluarga->id_keluarga, $upgradeKeluargaData);

            // Simpan jamaah-jamaah
            foreach ($jamaahsData as $index => $jamaahData) {
                $jamaahData = $this->normalizeJamaahData(
                    $jamaahData,
                    $data,
                    $index,
                    $feeAgentPerJamaah,
                    $diskonPerJamaah,
                    $data['id_diskon'] ?? null,
                    $nilaiDiskon,
                    $totalUpgradeKeluarga,
                    $jumlahJamaah
                );

                // Simpan upgrade hotel per jamaah (jika ada)
                $upgradeHotelsJamaah = $jamaahData['upgrade_hotels'] ?? [];
                unset($jamaahData['upgrade_hotels']);

                $jamaahData['id_keluarga'] = $keluarga->id_keluarga;

                $jamaah = Jamaah::create($jamaahData);

                // Simpan upgrade hotel personal
                if (!empty($upgradeHotelsJamaah)) {
                    $this->saveUpgradeHotelsJamaah($jamaah->id_jamaah, $upgradeHotelsJamaah);
                }

                // Simpan pivot keberangkatan
                $this->saveKeberangkatanPivot($jamaah, $jamaahData);
            }

            // Recalculate total keluarga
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

            $jamaahsData = $data['jamaahs'] ?? [];
            unset($data['jamaahs']);

            $diskonData = null;
            $nilaiDiskon = 0;
            if (!empty($data['id_diskon'])) {
                $diskonData = Diskon::find($data['id_diskon']);
                if ($diskonData && $diskonData->is_available) {
                    $nilaiDiskon = $diskonData->nilai_diskon;
                }
            }

            // Handle diskon usage count
            if ($keluarga->id_diskon && $keluarga->id_diskon != ($data['id_diskon'] ?? null)) {
                $oldDiskon = Diskon::find($keluarga->id_diskon);
                if ($oldDiskon) $oldDiskon->decrement('sudah_digunakan');
            }
            if ($diskonData && $diskonData->is_available && $keluarga->id_diskon != ($data['id_diskon'] ?? null)) {
                $diskonData->increment('sudah_digunakan');
            }

            $jumlahJamaah = count($jamaahsData);
            $totalFeeAgent = (int) ($data['fee_agent'] ?? 0);
            $feeAgentPerJamaah = $jumlahJamaah > 0 ? (int) round($totalFeeAgent / $jumlahJamaah) : 0;
            $diskonPerJamaah = $jumlahJamaah > 0 ? (int) round($nilaiDiskon / $jumlahJamaah) : 0;

            $data['jumlah_jamaah'] = $jumlahJamaah;
            $data['agent'] = $data['agent'] ?? null;
            $data['fee_agent'] = $totalFeeAgent;
            $data['fee_agent_per_jamaah'] = $feeAgentPerJamaah;
            $data['id_diskon'] = $data['id_diskon'] ?? null;
            $data['nilai_diskon'] = $nilaiDiskon;
            $data['diskon_per_jamaah'] = $diskonPerJamaah;

            // Total upgrade keluarga
            $totalUpgradeKeluarga = 0;
            $upgradeKeluargaData = [];
            foreach (($data['upgrade_hotels'] ?? []) as $up) {
                $hargaPerPax = (int) ($up['harga_per_pax'] ?? 0);
                $jumlahPax   = (int) ($up['jumlah_pax'] ?? 1);
                $totalUpgradeKeluarga += $hargaPerPax * $jumlahPax;
                $upgradeKeluargaData[] = $up;
            }
            unset($data['upgrade_hotels']);

            $data['total_upgrade_hotel'] = $totalUpgradeKeluarga;
            $data['upgrade_hotel_per_jamaah'] = $jumlahJamaah > 0
                ? (int) round($totalUpgradeKeluarga / $jumlahJamaah)
                : 0;

            $keluarga->update($data);

            // Ganti upgrade hotel level keluarga
            $this->saveUpgradeHotelsKeluarga($keluarga->id_keluarga, $upgradeKeluargaData);

            // Hapus jamaah lama yang tidak ada di payload baru
            $existingIds = array_filter(array_column($jamaahsData, 'id_jamaah'));
            Jamaah::where('id_keluarga', $keluarga->id_keluarga)
                ->when(!empty($existingIds), fn($q) => $q->whereNotIn('id_jamaah', $existingIds))
                ->delete();

            // Update / create jamaah
            foreach ($jamaahsData as $index => $jamaahData) {
                $jamaahData = $this->normalizeJamaahData(
                    $jamaahData,
                    $data,
                    $index,
                    $feeAgentPerJamaah,
                    $diskonPerJamaah,
                    $data['id_diskon'] ?? null,
                    $nilaiDiskon,
                    $totalUpgradeKeluarga,
                    $jumlahJamaah
                );

                $upgradeHotelsJamaah = $jamaahData['upgrade_hotels'] ?? [];
                unset($jamaahData['upgrade_hotels']);

                $jamaahData['id_keluarga'] = $keluarga->id_keluarga;

                $jamaahId = $jamaahData['id_jamaah'] ?? null;
                unset($jamaahData['id_jamaah']);

                if ($jamaahId) {
                    $jamaah = Jamaah::find($jamaahId);
                    if ($jamaah) {
                        $jamaah->update($jamaahData);
                    } else {
                        $jamaah = Jamaah::create($jamaahData);
                    }
                } else {
                    $jamaah = Jamaah::create($jamaahData);
                }

                if (!empty($upgradeHotelsJamaah)) {
                    $this->saveUpgradeHotelsJamaah($jamaah->id_jamaah, $upgradeHotelsJamaah);
                }

                $this->saveKeberangkatanPivot($jamaah, $jamaahData);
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
    // ==========================================
    public function recalculateKeluarga($idKeluarga)
    {
        $keluarga = Keluarga::with(['jamaahs', 'upgradeHotels'])->find($idKeluarga);
        if (!$keluarga) return;

        $totalTagihan = 0;
        $totalDibayar = 0;
        $totalRefund  = 0;

        foreach ($keluarga->jamaahs as $jamaah) {
            $totalTagihan += (int) $jamaah->total_tagihan_setelah_diskon;
            $totalDibayar += (int) $jamaah->total_dibayar;
            $totalRefund  += (int) $jamaah->total_refund;
        }

        $sisa = max(0, $totalTagihan - $totalDibayar);
        $kelebihan = max(0, $totalDibayar - $totalTagihan);

        $status = 'Belum Bayar';
        if ($sisa <= 0) {
            $status = 'Lunas';
        } elseif ($totalDibayar > 0) {
            $status = 'DP';
        }

        $keluarga->update([
            'jumlah_jamaah'         => $keluarga->jamaahs->count(),
            'total_tagihan'         => $totalTagihan,
            'total_dibayar'         => $totalDibayar,
            'total_refund'          => $totalRefund,
            'sisa_tagihan'          => $sisa,
            'sisa_kelebihan_bayar'  => max(0, $kelebihan - $totalRefund),
            'status_pembayaran'     => $status,
        ]);
    }

    // ==========================================
    // HELPERS
    // ==========================================
    private function normalizeJamaahData(
        array $jamaahData,
        array $keluargaData,
        int $index,
        int $feeAgentPerJamaah,
        int $diskonPerJamaah,
        $idDiskon,
        int $nilaiDiskon,
        int $totalUpgradeKeluarga,
        int $jumlahJamaah
    ): array {
        $jamaahData['is_kepala_keluarga'] = ($index === 0) || !empty($jamaahData['is_kepala_keluarga']);
        $jamaahData['hubungan_keluarga'] = $jamaahData['hubungan_keluarga'] ?? null;

        // Default produk / agent / diskon dari level keluarga
        $jamaahData['produk_paket'] = $jamaahData['produk_paket'] ?? ($keluargaData['produk_paket'] ?? null);
        $jamaahData['agent_name']   = $jamaahData['agent_name'] ?? ($keluargaData['agent'] ?? null);
        $jamaahData['fee_agent']    = $feeAgentPerJamaah;
        $jamaahData['id_diskon']    = $idDiskon;
        $jamaahData['nilai_diskon'] = $diskonPerJamaah;
        $jamaahData['total_diskon'] = $diskonPerJamaah;

        // Kota asal default dari flow keluarga
        if (empty($jamaahData['kota_asal']) && !empty($keluargaData['kota_asal_default'])) {
            $jamaahData['kota_asal'] = $keluargaData['kota_asal_default'];
        }

        // Bumi pulau & bandara dari kota asal
        $kota = KotaAsal::where('nama_kota', $jamaahData['kota_asal'] ?? null)->first();
        if ($kota) {
            $jamaahData['pulau'] = $kota->pulau;
            $jamaahData['bandara_keberangkatan'] = $kota->bandara_terdekat;
        }

        // Passport
        $jamaahData['is_pembuatan_passport'] = (bool) ($jamaahData['is_pembuatan_passport'] ?? false);
        $jamaahData['pendampingan_fee'] = (int) ($jamaahData['pendampingan_fee'] ?? 0);
        $jamaahData['pendampingan_fee_petugas'] = (int) ($jamaahData['pendampingan_fee_petugas'] ?? 0);
        if (!$jamaahData['is_pembuatan_passport']) {
            $jamaahData['pendampingan_fee_petugas'] = 0;
        }

        // Default keberangkatan dari keluarga
        if (empty($jamaahData['bulan_keberangkatan']) && !empty($keluargaData['bulan_keberangkatan'])) {
            $jamaahData['bulan_keberangkatan'] = $keluargaData['bulan_keberangkatan'];
            $jamaahData['tahun_keberangkatan'] = $keluargaData['tahun_keberangkatan'];
            $jamaahData['bulan_harga']         = $keluargaData['bulan_harga'];
            $jamaahData['tahun_harga']         = $keluargaData['tahun_harga'];
        }

        // Keberangkatan data (untuk pivot)
        if (empty($jamaahData['keberangkatan_data']) && !empty($keluargaData['id_produk_keberangkatan'])) {
            $jamaahData['keberangkatan_data'] = [[
                'id_produk_keberangkatan' => $keluargaData['id_produk_keberangkatan'],
                'id_produk_harga_bulanan' => $keluargaData['id_produk_harga_bulanan'] ?? null,
                'harga'                   => $keluargaData['harga_default'] ?? 0,
                'bulan_harga'             => $keluargaData['bulan_harga'] ?? null,
                'tahun_harga'             => $keluargaData['tahun_harga'] ?? null,
            ]];
        }

        // Total upgrade per jamaah (personal + share keluarga)
        $upgradeShare = $jumlahJamaah > 0 ? (int) round($totalUpgradeKeluarga / $jumlahJamaah) : 0;

        // harga produk & tagihan
        $hargaProduk = 0;
        if (!empty($jamaahData['keberangkatan_data'][0]['harga'])) {
            $hargaProduk = (int) $jamaahData['keberangkatan_data'][0]['harga'];
        }

        $passportFee = $jamaahData['pendampingan_fee'] + $jamaahData['pendampingan_fee_petugas'];
        $totalTagihanKotor = $hargaProduk + $passportFee + $upgradeShare;
        $totalTagihanSetelahDiskon = max(0, $totalTagihanKotor - $diskonPerJamaah);

        $jamaahData['total_tagihan_sebelum_diskon'] = $totalTagihanKotor;
        $jamaahData['total_tagihan_setelah_diskon'] = $totalTagihanSetelahDiskon;

        $totalDibayar = (int) ($jamaahData['total_dibayar'] ?? 0);
        $jamaahData['total_dibayar'] = $totalDibayar;
        $jamaahData['total_refund'] = 0;
        $jamaahData['sisa_tagihan'] = max(0, $totalTagihanSetelahDiskon - $totalDibayar);
        $jamaahData['sisa_kelebihan_bayar'] = max(0, $totalDibayar - $totalTagihanSetelahDiskon);

        if ($jamaahData['sisa_tagihan'] <= 0) {
            $jamaahData['status_pembayaran'] = 'Lunas';
        } elseif ($totalDibayar <= 0) {
            $jamaahData['status_pembayaran'] = 'Belum Bayar';
        } else {
            $jamaahData['status_pembayaran'] = 'DP';
        }

        return $jamaahData;
    }

    private function saveKeberangkatanPivot(Jamaah $jamaah, array $jamaahData): void
    {
        $keberangkatanData = $jamaahData['keberangkatan_data'] ?? [];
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
