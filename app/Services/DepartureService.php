<?php

namespace App\Services;

use App\Models\Departure;
use App\Models\DepartureJamaah;
use App\Models\DepartureHotelDetail;
use App\Models\DeparturePerlengkapan;
use App\Models\DepartureJenisTransaksi;
use App\Models\DeparturePaketTourHotel;
use App\Models\DeparturePembayaranTakTerduga;
use App\Models\PerlengkapanJamaah;
use App\Models\ProdukPaket;
use App\Models\Jamaah;
use App\Models\StatusKeberangkatan;
use App\Models\Maskapai;
use App\Models\Hotel;
use App\Models\Kamar;
use App\Models\Perlengkapan;
use App\Models\JenisTransaksi;
use App\Models\DepartureJenisTransaksiJamaah;
use Illuminate\Support\Facades\DB;

class DepartureService
{
   public function getAll(array $filters = [])
{
    $query = Departure::with([
        'produk', 'statusKeberangkatan',
        'maskapaiDomestikBerangkat', 'maskapaiDomestikPulang',
        'maskapaiInternasionalBerangkat', 'maskapaiInternasionalPulang',
        'hotelMekkah', 'hotelMadinah', 'hotelTransit',
        'jamaahs',
        'departurePerlengkapan.perlengkapan',
        'departureJenisTransaksis.jenisTransaksi',
        'departurePaketTourHotels.hotel',
        'pembayaranTakTerduga',
    ]);

    // Filter search (LIKE multi-kolom)
    if (!empty($filters['search'])) {
        $search = $filters['search'];
        $query->where(function ($q) use ($search) {
            $q->where('nama_keberangkatan', 'like', "%{$search}%")
              ->orWhere('kode_keberangkatan', 'like', "%{$search}%")
              ->orWhere('produk_paket', 'like', "%{$search}%");
        });
    }

    // Filter status keberangkatan
    if (!empty($filters['status'])) {
        $query->where('id_status', $filters['status']);
    }

    // Filter produk paket
    if (!empty($filters['produk_paket'])) {
        $query->where('produk_paket', $filters['produk_paket']);
    }

    // Filter bulan keberangkatan
    if (!empty($filters['bulan_keberangkatan'])) {
        $query->where('bulan_keberangkatan', $filters['bulan_keberangkatan']);
    }

    // Filter tahun keberangkatan
    if (!empty($filters['tahun_keberangkatan'])) {
        $query->where('tahun_keberangkatan', $filters['tahun_keberangkatan']);
    }

    // Filter status perjalanan (selesai / belum)
    if (!empty($filters['status_perjalanan'])) {
        if ($filters['status_perjalanan'] === 'selesai') {
            $query->where('perjalanan_selesai', true);
        } elseif ($filters['status_perjalanan'] === 'belum') {
            $query->where(function ($q) {
                $q->where('perjalanan_selesai', false)
                  ->orWhereNull('perjalanan_selesai');
            });
        }
    }

    // Filter status kuota
    if (!empty($filters['status_kuota'])) {
        if ($filters['status_kuota'] === 'tersedia') {
            $query->whereColumn('jamaah_terdaftar', '<', 'kuota');
        } elseif ($filters['status_kuota'] === 'penuh') {
            $query->whereColumn('jamaah_terdaftar', '>=', 'kuota');
        }
    }

    // Filter jumlah jamaah
    if (!empty($filters['jumlah_jamaah'])) {
        switch ($filters['jumlah_jamaah']) {
            case 'kosong':
                $query->where('jamaah_terdaftar', 0);
                break;
            case '1-10':
                $query->whereBetween('jamaah_terdaftar', [1, 10]);
                break;
            case '11-20':
                $query->whereBetween('jamaah_terdaftar', [11, 20]);
                break;
            case 'gt20':
                $query->where('jamaah_terdaftar', '>', 20);
                break;
        }
    }

    return $query->orderBy('tanggal_keberangkatan', 'desc')->paginate(10);
}

public function getFilterOptions()
{
    return [
        'produkPaketList' => $this->getProdukPaketDistinct(),
        'statusPerjalananList' => [
            ''        => 'Semua Perjalanan',
            'belum'   => 'Belum Selesai',
            'selesai' => 'Selesai',
        ],
        'statusKuotaList' => [
            ''         => 'Semua Kuota',
            'tersedia' => 'Tersedia',
            'penuh'    => 'Penuh',
        ],
        'jumlahJamaahList' => [
            ''     => 'Semua Jumlah',
            'kosong' => 'Kosong (0)',
            '1-10'   => '1–10 Jamaah',
            '11-20'  => '11–20 Jamaah',
            'gt20'   => '> 20 Jamaah',
        ],
    ];
}

private function getProdukPaketDistinct()
{
    $list = ['' => 'Semua Produk'];
    $produks = Departure::query()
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

    public function getById($id)
    {
        return Departure::with([
            'produk',
            'produk.paketTour',
            'produk.paketTour.hotels',
            'produk.paketTour.hotels.kamars',
            'statusKeberangkatan',
            'maskapaiDomestikBerangkat',
            'maskapaiDomestikPulang',
            'maskapaiInternasionalBerangkat',
            'maskapaiInternasionalPulang',
            'hotelMekkah',
            'hotelMadinah',
            'hotelTransit',
            'jamaahs',
            'jamaahs.diskon',
            'jamaahs.upgradeHotels.hotel',
            'jamaahs.upgradeHotels.kamar',
            'jamaahs.keluarga.upgradeHotels.hotel',
            'jamaahs.keluarga.jamaahs',
            'hotelMekkahDetails',
            'hotelMadinahDetails',
            'hotelTransitDetails',
            'departurePerlengkapan.perlengkapan',
            'departurePerlengkapan.perlengkapanJamaahs.jamaah',
            'departureJenisTransaksis.jenisTransaksi',
            'departureJenisTransaksis.departureJenisTransaksiJamaahs.jamaah',
            'departurePaketTourHotels.hotel',
            'departurePaketTourHotels.hotel.kamars',
            'departurePaketTourHotels.kamar',
            'departurePaketTourHotels.paketTour',
            'pembayaranTakTerduga',
            'penandaSelesai',
        ])->findOrFail($id);
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $produk = ProdukPaket::findOrFail($data['id_produk']);
            $data['produk_paket'] = $produk->nama_produk;

            $kodeProduk = $produk->kode_produk ?? 'PKT';
            $data['kode_keberangkatan'] = Departure::generateKode($kodeProduk);

            $data['is_maskapai_complete'] = false;
            $data['is_hotel_complete'] = false;
            $data['is_jamaah_complete'] = false;
            $data['is_catatan_complete'] = false;
            $data['is_perlengkapan_complete'] = false;

            $departure = Departure::create($data);

            return $departure->load(['statusKeberangkatan', 'produk']);
        });
    }

    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $departure = Departure::findOrFail($id);

            $idProduk = $data['id_produk'] ?? $departure->id_produk;
            $produk = ProdukPaket::findOrFail($idProduk);

            $data['produk_paket'] = $produk->nama_produk;

            $idProdukBerubah = ((int) $idProduk !== (int) $departure->id_produk);

            $departure->update($data);

            if ($idProdukBerubah) {
                $jamaahIds = DB::table('departure_jamaahs')
                    ->where('id_departure', $id)
                    ->pluck('id_jamaah')
                    ->toArray();

                if (!empty($jamaahIds)) {
                    DB::table('jamaahs')
                        ->whereIn('id_jamaah', $jamaahIds)
                        ->update(['produk_paket' => $produk->nama_produk]);
                }
            }

            return $departure->load(['statusKeberangkatan', 'produk']);
        });
    }

    public function syncProdukSnapshot($id = null)
    {
        return DB::transaction(function () use ($id) {
            $query = Departure::query()->with(['produk', 'jamaahs']);

            if ($id !== null) {
                $query->where('id_departure', $id);
            }

            $updatedDepartures = 0;
            $updatedJamaahs = 0;

            $query->chunk(100, function ($departures) use (&$updatedDepartures, &$updatedJamaahs) {
                foreach ($departures as $departure) {
                    if (!$departure->produk) {
                        continue;
                    }

                    $namaBaru = $departure->produk->nama_produk;

                    if ($departure->produk_paket !== $namaBaru) {
                        $departure->produk_paket = $namaBaru;
                        $departure->saveQuietly();
                        $updatedDepartures++;
                    }

                    $jamaahIds = $departure->jamaahs->pluck('id_jamaah')->toArray();
                    if (!empty($jamaahIds)) {
                        $affected = DB::table('jamaahs')
                            ->whereIn('id_jamaah', $jamaahIds)
                            ->where(function ($q) use ($namaBaru) {
                                $q->whereNull('produk_paket')
                                  ->orWhere('produk_paket', '!=', $namaBaru);
                            })
                            ->update(['produk_paket' => $namaBaru]);

                        $updatedJamaahs += $affected;
                    }
                }
            });

            return [
                'departures_updated' => $updatedDepartures,
                'jamaahs_updated'    => $updatedJamaahs,
            ];
        });
    }

    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $departure = Departure::findOrFail($id);
            $nama = $departure->nama_keberangkatan;

            $departure->departureJamaahs()->delete();
            $departure->departurePerlengkapan()->delete();
            $departure->departureJenisTransaksis()->delete();
            $departure->hotelDetails()->delete();
            $departure->departurePaketTourHotels()->delete();
            $departure->pembayaranTakTerduga()->delete();

            $departure->delete();

            return $nama;
        });
    }

    public function updateMaskapai($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $departure = $this->getById($id);
            $departure->update($data);

            $isComplete = $departure->id_maskapai_domestik_berangkat &&
                $departure->id_maskapai_domestik_pulang &&
                $departure->id_maskapai_internasional_berangkat &&
                $departure->id_maskapai_internasional_pulang;

            $departure->is_maskapai_complete = $isComplete;
            $departure->save();
            $departure->recalculate();

            return $departure->load([
                'maskapaiDomestikBerangkat',
                'maskapaiDomestikPulang',
                'maskapaiInternasionalBerangkat',
                'maskapaiInternasionalPulang'
            ]);
        });
    }

    public function updateHotel($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $departure = $this->getById($id);

            $departure->update([
                'id_hotel_mekkah' => $data['id_hotel_mekkah'] ?? null,
                'id_hotel_madinah' => $data['id_hotel_madinah'] ?? null,
                'id_hotel_transit' => $data['id_hotel_transit'] ?? null,
            ]);

            DepartureHotelDetail::where('id_departure', $id)->delete();

            if (!empty($data['kamar_ids'])) {
                foreach ($data['kamar_ids'] as $kamarId) {
                    $kamar = Kamar::find($kamarId);
                    if ($kamar) {
                        $idHotel = null;
                        if ($departure->id_hotel_mekkah && $kamar->id_hotel == $departure->id_hotel_mekkah) {
                            $idHotel = $departure->id_hotel_mekkah;
                        } elseif ($departure->id_hotel_madinah && $kamar->id_hotel == $departure->id_hotel_madinah) {
                            $idHotel = $departure->id_hotel_madinah;
                        } elseif ($departure->id_hotel_transit && $kamar->id_hotel == $departure->id_hotel_transit) {
                            $idHotel = $departure->id_hotel_transit;
                        }

                        if ($idHotel) {
                            $hargaPerMalam = isset($data['kamar_harga'][$kamarId])
                                ? (int) $data['kamar_harga'][$kamarId]
                                : 0;

                            DepartureHotelDetail::create([
                                'id_departure' => $id,
                                'id_hotel' => $idHotel,
                                'id_kamar' => $kamarId,
                                'tipe_kamar' => $kamar->tipe_kamar,
                                'jumlah_kamar' => $data['kamar_jumlah'][$kamarId] ?? 1,
                                'harga_per_malam' => $hargaPerMalam,
                                'durasi_menginap' => $data['kamar_durasi'][$kamarId] ?? 1,
                                'catatan' => $data['kamar_catatan'][$kamarId] ?? null,
                            ]);
                        }
                    }
                }
            }

            $isComplete = $departure->id_hotel_mekkah &&
                $departure->id_hotel_madinah &&
                $departure->id_hotel_transit;

            $departure->is_hotel_complete = $isComplete;
            $departure->save();
            $departure->recalculate();

            return $departure->load([
                'hotelMekkah',
                'hotelMadinah',
                'hotelTransit',
                'hotelMekkahDetails',
                'hotelMadinahDetails',
                'hotelTransitDetails'
            ]);
        });
    }

    public function updateJamaah($id, array $data)
{
    return DB::transaction(function () use ($id, $data) {
        $departure = Departure::findOrFail($id);

        if (isset($data['jamaah_ids'])) {
            // buang duplikat supaya hitungan akurat
            $newJamaahs = array_values(array_unique($data['jamaah_ids']));

            // ✅ CEK KUOTA: daftar yang dikirim = kondisi akhir
            if ($departure->kuota > 0 && count($newJamaahs) > $departure->kuota) {
                throw new \Exception(
                    'Kuota terlampaui! Kuota: ' . $departure->kuota .
                    ', jamaah yang dipilih: ' . count($newJamaahs) .
                    '. Kurangi ' . (count($newJamaahs) - $departure->kuota) . ' jamaah.'
                );
            }

            $currentJamaahs = DepartureJamaah::where('id_departure', $id)
                ->pluck('id_jamaah')
                ->toArray();

            $toRemove = array_diff($currentJamaahs, $newJamaahs);
            foreach ($toRemove as $jamaahId) {
                DepartureJamaah::where('id_departure', $id)
                    ->where('id_jamaah', $jamaahId)
                    ->delete();
            }

            $toAdd = array_diff($newJamaahs, $currentJamaahs);
            foreach ($toAdd as $jamaahId) {
                DepartureJamaah::create([
                    'id_departure' => $id,
                    'id_jamaah' => $jamaahId,
                    'status_keberangkatan' => 'Terdaftar',
                    'catatan' => null,
                ]);
            }

            $totalJamaah = DepartureJamaah::where('id_departure', $id)->count();
            $departure->jamaah_terdaftar = $totalJamaah;
            $departure->is_jamaah_complete = $totalJamaah > 0;
            $departure->save();

            $departure->recalculate();
        }

        return $departure->load([
            'jamaahs',
            'jamaahs.diskon',
            'jamaahs.upgradeHotels.hotel',
            'jamaahs.keluarga.upgradeHotels.hotel',
            'jamaahs.keluarga.jamaahs'
        ]);
    });
}

    public function updateHargaAsliUpgrade($departureId, $hargaAsli)
    {
        return DB::transaction(function () use ($departureId, $hargaAsli) {
            $departure = Departure::findOrFail($departureId);
            $departure->harga_asli_upgrade_total = (int) $hargaAsli;
            $departure->save();

            $departure->recalculate();

            return $departure->fresh();
        });
    }

    public function updateCatatan($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $departure = $this->getById($id);
            $departure->update(['catatan' => $data['catatan'] ?? null]);

            $departure->is_catatan_complete = !empty($departure->catatan);
            $departure->save();

            return $departure;
        });
    }

    public function addMultiplePerlengkapanToDeparture($departureId, array $perlengkapanIds, array $data = [])
    {
        return DB::transaction(function () use ($departureId, $perlengkapanIds, $data) {
            $departure = $this->getById($departureId);
            $added = [];
            $addedNames = [];

            foreach ($perlengkapanIds as $perlengkapanId) {
                $perlengkapan = Perlengkapan::find($perlengkapanId);
                if (!$perlengkapan) continue;

                $exists = DeparturePerlengkapan::where('id_departure', $departureId)
                    ->where('id_perlengkapan', $perlengkapanId)
                    ->exists();

                if ($exists) continue;

                $jumlahPerJamaah = $data['jumlah_per_jamaah'] ?? 1;
                $hargaSatuan = $perlengkapan->harga_satuan;
                $totalJamaah = $departure->jamaahs->count();
                $totalHarga = $hargaSatuan * $jumlahPerJamaah * $totalJamaah;

                $departurePerlengkapan = DeparturePerlengkapan::create([
                    'id_departure' => $departureId,
                    'id_perlengkapan' => $perlengkapanId,
                    'jumlah_per_jamaah' => $jumlahPerJamaah,
                    'harga_satuan' => $hargaSatuan,
                    'total_harga' => $totalHarga,
                    'keterangan' => $data['keterangan'] ?? null,
                    'is_active' => true,
                ]);

                $jamaahs = $departure->jamaahs;
                foreach ($jamaahs as $jamaah) {
                    PerlengkapanJamaah::create([
                        'id_jamaah' => $jamaah->id_jamaah,
                        'id_departure_perlengkapan' => $departurePerlengkapan->id,
                        'jumlah' => $jumlahPerJamaah,
                        'harga_satuan' => $hargaSatuan,
                        'total_harga' => $hargaSatuan * $jumlahPerJamaah,
                        'status_terima' => 'Belum Diterima',
                        'keterangan' => $data['keterangan'] ?? null,
                    ]);
                }

                $added[] = $departurePerlengkapan;
                $addedNames[] = $perlengkapan->nama_perlengkapan;
            }

            if (count($added) > 0) {
                $departure->is_perlengkapan_complete = true;
                $departure->save();
                $departure->recalculate();
            }

            return [
                'departure' => $departure,
                'added' => $added,
                'addedNames' => $addedNames,
                'count' => count($added)
            ];
        });
    }

    public function removePerlengkapanFromDeparture($departureId, $departurePerlengkapanId)
    {
        return DB::transaction(function () use ($departureId, $departurePerlengkapanId) {
            $departurePerlengkapan = DeparturePerlengkapan::where('id_departure', $departureId)
                ->where('id', $departurePerlengkapanId)
                ->firstOrFail();

            $departurePerlengkapan->perlengkapanJamaahs()->delete();
            $departurePerlengkapan->delete();

            $departure = $this->getById($departureId);

            $count = $departure->departurePerlengkapan()->count();
            if ($count == 0) {
                $departure->is_perlengkapan_complete = false;
                $departure->save();
            }

            $departure->recalculate();

            return true;
        });
    }

    public function togglePerlengkapanStatus($departureId, $departurePerlengkapanId)
    {
        return DB::transaction(function () use ($departureId, $departurePerlengkapanId) {
            $departurePerlengkapan = DeparturePerlengkapan::where('id_departure', $departureId)
                ->where('id', $departurePerlengkapanId)
                ->firstOrFail();
            $departurePerlengkapan->is_active = !$departurePerlengkapan->is_active;
            $departurePerlengkapan->save();

            return $departurePerlengkapan;
        });
    }

    public function updatePerlengkapanStatusJamaah($departurePerlengkapanId, $jamaahId, $status)
    {
        return DB::transaction(function () use ($departurePerlengkapanId, $jamaahId, $status) {
            $perlengkapanJamaah = PerlengkapanJamaah::where('id_departure_perlengkapan', $departurePerlengkapanId)
                ->where('id_jamaah', $jamaahId)
                ->firstOrFail();

            $perlengkapanJamaah->status_terima = $status;
            $perlengkapanJamaah->save();

            $departurePerlengkapan = $perlengkapanJamaah->departurePerlengkapan;
            if ($departurePerlengkapan && $departurePerlengkapan->departure) {
                $departurePerlengkapan->departure->recalculate();
            }

            return $perlengkapanJamaah;
        });
    }

    public function getPerlengkapanOptionsForDeparture($departureId)
    {
        $existingIds = DeparturePerlengkapan::where('id_departure', $departureId)
            ->pluck('id_perlengkapan')
            ->toArray();

        return Perlengkapan::whereNotIn('id_perlengkapan', $existingIds)
            ->orderBy('nama_perlengkapan')
            ->get();
    }

    public function getPerlengkapanByDeparture($departureId)
    {
        return DeparturePerlengkapan::with(['perlengkapan', 'perlengkapanJamaahs.jamaah'])
            ->where('id_departure', $departureId)
            ->get();
    }

    public function getJenisTransaksiOptions()
    {
        return JenisTransaksi::orderBy('nama')->get();
    }

    public function getAvailableJenisTransaksi($departureId)
    {
        $existingIds = DepartureJenisTransaksi::where('id_departure', $departureId)
            ->pluck('id_jenis_transaksi')
            ->toArray();

        return JenisTransaksi::whereNotIn('id_jenis', $existingIds)
            ->orderBy('nama')
            ->get();
    }

    public function getJenisTransaksiByDeparture($departureId)
    {
        return DepartureJenisTransaksi::with('jenisTransaksi')
            ->where('id_departure', $departureId)
            ->get();
    }

    public function addMultipleJenisTransaksiToDeparture($departureId, array $jenisTransaksiData)
    {
        return DB::transaction(function () use ($departureId, $jenisTransaksiData) {
            $departure = $this->getById($departureId);
            $totalJamaah = $departure->jamaahs->count();

            if ($totalJamaah == 0) {
                throw new \Exception('Tidak ada jamaah terdaftar.');
            }

            $added = [];

            foreach ($jenisTransaksiData as $data) {
                $jenisTransaksiId = $data['id_jenis_transaksi'];
                $hargaTotal = $data['harga_total'] ?? 0;
                $catatan = $data['catatan'] ?? null;

                $exists = DepartureJenisTransaksi::where('id_departure', $departureId)
                    ->where('id_jenis_transaksi', $jenisTransaksiId)
                    ->exists();

                if ($exists) continue;

                $hargaSatuan = round($hargaTotal / $totalJamaah);

                $departureJenisTransaksi = DepartureJenisTransaksi::create([
                    'id_departure' => $departureId,
                    'id_jenis_transaksi' => $jenisTransaksiId,
                    'harga_satuan' => $hargaSatuan,
                    'total_harga' => $hargaTotal,
                    'catatan' => $catatan,
                ]);

                foreach ($departure->jamaahs as $jamaah) {
                    DepartureJenisTransaksiJamaah::create([
                        'id_departure_jenis_transaksi' => $departureJenisTransaksi->id,
                        'id_jamaah' => $jamaah->id_jamaah,
                        'jumlah' => 1,
                        'harga_satuan' => $hargaSatuan,
                        'total_harga' => $hargaSatuan,
                        'status_terima' => 'Belum Diterima',
                        'keterangan' => $catatan,
                    ]);
                }

                $added[] = $departureJenisTransaksi;
            }

            if (count($added) > 0) {
                $departure->recalculate();
            }

            return [
                'departure' => $departure,
                'added' => $added,
                'count' => count($added)
            ];
        });
    }

    public function removeJenisTransaksiFromDeparture($departureId, $jenisTransaksiId)
    {
        return DB::transaction(function () use ($departureId, $jenisTransaksiId) {
            $departureJenisTransaksi = DepartureJenisTransaksi::where('id_departure', $departureId)
                ->where('id_jenis_transaksi', $jenisTransaksiId)
                ->first();

            if ($departureJenisTransaksi) {
                $departureJenisTransaksi->departureJenisTransaksiJamaahs()->delete();
                $departureJenisTransaksi->delete();
            }

            $departure = $this->getById($departureId);
            $departure->recalculate();
            return $departure;
        });
    }

    public function updateJenisTransaksiHarga($departureId, $jenisTransaksiId, $hargaTotal)
    {
        return DB::transaction(function () use ($departureId, $jenisTransaksiId, $hargaTotal) {
            $departure = $this->getById($departureId);
            $totalJamaah = $departure->jamaahs->count();

            if ($totalJamaah == 0) {
                throw new \Exception('Tidak ada jamaah terdaftar.');
            }

            $pivot = DepartureJenisTransaksi::where('id_departure', $departureId)
                ->where('id_jenis_transaksi', $jenisTransaksiId)
                ->firstOrFail();

            $hargaSatuan = round($hargaTotal / $totalJamaah);

            $pivot->update([
                'harga_satuan' => $hargaSatuan,
                'total_harga' => $hargaTotal,
            ]);

            $pivot->departureJenisTransaksiJamaahs()->update([
                'harga_satuan' => $hargaSatuan,
                'total_harga' => $hargaSatuan,
            ]);

            $departure->recalculate();
            return $departure;
        });
    }

    public function updateJenisTransaksiStatusJamaah($departureJenisTransaksiId, $jamaahId, $status)
    {
        return DB::transaction(function () use ($departureJenisTransaksiId, $jamaahId, $status) {
            $record = DepartureJenisTransaksiJamaah::where('id_departure_jenis_transaksi', $departureJenisTransaksiId)
                ->where('id_jamaah', $jamaahId)
                ->firstOrFail();

            $record->status_terima = $status;
            $record->save();

            $departureJenisTransaksi = $record->departureJenisTransaksi;
            if ($departureJenisTransaksi && $departureJenisTransaksi->departure) {
                $departureJenisTransaksi->departure->recalculate();
            }

            return $record;
        });
    }

    public function getJenisTransaksiDetail($departureJenisTransaksiId)
    {
        return DepartureJenisTransaksi::with([
            'jenisTransaksi',
            'departureJenisTransaksiJamaahs.jamaah',
            'departure',
        ])->findOrFail($departureJenisTransaksiId);
    }

    public function syncAllDepartureData($id)
    {
        return DB::transaction(function () use ($id) {
            $departure = $this->getById($id);

            $jamaahCount = $departure->jamaahs->count();

            if ($jamaahCount == 0) {
                throw new \Exception('Tidak ada jamaah terdaftar. Tambahkan jamaah terlebih dahulu.');
            }

            $perlengkapanList = DeparturePerlengkapan::where('id_departure', $id)->get();

            foreach ($perlengkapanList as $perlengkapan) {
                $perlengkapan->total_harga = $perlengkapan->harga_satuan
                    * $perlengkapan->jumlah_per_jamaah
                    * $jamaahCount;
                $perlengkapan->save();

                $existingJamaahIds = $perlengkapan->perlengkapanJamaahs->pluck('id_jamaah')->toArray();
                $currentJamaahIds = $departure->jamaahs->pluck('id_jamaah')->toArray();

                $newJamaahIds = array_diff($currentJamaahIds, $existingJamaahIds);
                foreach ($newJamaahIds as $jamaahId) {
                    PerlengkapanJamaah::create([
                        'id_jamaah' => $jamaahId,
                        'id_departure_perlengkapan' => $perlengkapan->id,
                        'jumlah' => $perlengkapan->jumlah_per_jamaah,
                        'harga_satuan' => $perlengkapan->harga_satuan,
                        'total_harga' => $perlengkapan->harga_satuan * $perlengkapan->jumlah_per_jamaah,
                        'status_terima' => 'Belum Diterima',
                        'keterangan' => $perlengkapan->keterangan,
                    ]);
                }

                $removedJamaahIds = array_diff($existingJamaahIds, $currentJamaahIds);
                if (!empty($removedJamaahIds)) {
                    PerlengkapanJamaah::where('id_departure_perlengkapan', $perlengkapan->id)
                        ->whereIn('id_jamaah', $removedJamaahIds)
                        ->delete();
                }
            }

            $jenisTransaksiList = DepartureJenisTransaksi::where('id_departure', $id)->get();

            foreach ($jenisTransaksiList as $item) {
                $item->harga_satuan = $jamaahCount > 0
                    ? round($item->total_harga / $jamaahCount)
                    : 0;
                $item->save();

                $existingJamaahIds = $item->departureJenisTransaksiJamaahs->pluck('id_jamaah')->toArray();
                $currentJamaahIds = $departure->jamaahs->pluck('id_jamaah')->toArray();

                $newJamaahIds = array_diff($currentJamaahIds, $existingJamaahIds);
                foreach ($newJamaahIds as $jamaahId) {
                    DepartureJenisTransaksiJamaah::create([
                        'id_departure_jenis_transaksi' => $item->id,
                        'id_jamaah' => $jamaahId,
                        'jumlah' => 1,
                        'harga_satuan' => $item->harga_satuan,
                        'total_harga' => $item->harga_satuan,
                        'status_terima' => 'Belum Diterima',
                        'keterangan' => $item->catatan,
                    ]);
                }

                $item->departureJenisTransaksiJamaahs()->update([
                    'harga_satuan' => $item->harga_satuan,
                    'total_harga' => $item->harga_satuan,
                ]);

                $removedJamaahIds = array_diff($existingJamaahIds, $currentJamaahIds);
                if (!empty($removedJamaahIds)) {
                    $item->departureJenisTransaksiJamaahs()
                        ->whereIn('id_jamaah', $removedJamaahIds)
                        ->delete();
                }
            }

            $departure->recalculate();

            $departure->is_perlengkapan_complete = $departure->departurePerlengkapan()->count() > 0;
            $departure->is_jamaah_complete = $jamaahCount > 0;
            $departure->save();

            return $departure->fresh();
        });
    }

    public function getAvailableJamaahsForSync($departureId)
    {
        $departure = Departure::find($departureId);
        if (!$departure) return collect();

        $subquery = DepartureJamaah::select('id_jamaah')
            ->join('departures', 'departures.id_departure', '=', 'departure_jamaahs.id_departure')
            ->join('status_keberangkatans', 'status_keberangkatans.id_status', '=', 'departures.id_status')
            ->whereIn('status_keberangkatans.nama_status', ['Aktif', 'Berangkat']);

        $query = Jamaah::whereNotIn('id_jamaah', $subquery);

        if ($departure->produk_paket) {
            $query->whereRaw('TRIM(produk_paket) = ?', [trim($departure->produk_paket)]);
        }

        if ($departure->bulan_keberangkatan && $departure->tahun_keberangkatan) {
            $bulan = $departure->bulan_keberangkatan;
            $tahun = $departure->tahun_keberangkatan;

            $query->where(function ($q) use ($bulan, $tahun) {
                $q->whereHas('keberangkatan', function ($subQ) use ($bulan, $tahun) {
                    $subQ->where('bulan_keberangkatan', $bulan)
                        ->where('tahun_keberangkatan', $tahun);
                })
                ->orWhere(function ($subQ) use ($bulan, $tahun) {
                    $subQ->where('bulan_keberangkatan', $bulan)
                        ->where('tahun_keberangkatan', $tahun);
                })
                ->orWhere(function ($subQ) {
                    $subQ->whereNull('bulan_keberangkatan')
                        ->whereNull('tahun_keberangkatan')
                        ->whereDoesntHave('keberangkatan');
                });
            });
        }

        return $query->orderBy('nama_lengkap')->get();
    }

    public function syncJamaahsForDeparture($departureId)
    {
        return DB::transaction(function () use ($departureId) {
            $departure = $this->getById($departureId);
            $availableJamaahs = $this->getAvailableJamaahs($departureId);
            $currentJamaahIds = $departure->jamaahs->pluck('id_jamaah')->toArray();
            $newJamaahIds = $availableJamaahs->pluck('id_jamaah')->toArray();
            $toAdd = array_diff($newJamaahIds, $currentJamaahIds);

            $addedCount = 0;
            $addedNames = [];
            foreach ($toAdd as $jamaahId) {
                try {
                    $jamaah = Jamaah::find($jamaahId);
                    $departure->addJamaah($jamaahId);
                    $addedCount++;
                    $addedNames[] = $jamaah->nama_lengkap;
                } catch (\Exception $e) {
                    // Skip
                }
            }

            $departure->is_jamaah_complete = $departure->jamaahs()->count() > 0;
            $departure->save();
            $departure->recalculate();

            return [
                'departure' => $departure,
                'added_count' => $addedCount,
                'added_names' => $addedNames,
                'total_jamaahs' => $departure->jamaahs->count()
            ];
        });
    }

    public function getAvailableJamaahs($departureId = null)
    {
        $departure = $departureId ? Departure::find($departureId) : null;

        $subquery = DepartureJamaah::select('id_jamaah')
            ->join('departures', 'departures.id_departure', '=', 'departure_jamaahs.id_departure')
            ->join('status_keberangkatans', 'status_keberangkatans.id_status', '=', 'departures.id_status')
            ->whereIn('status_keberangkatans.nama_status', ['Aktif', 'Berangkat']);

        if ($departureId) {
            $subquery->where('departures.id_departure', '!=', $departureId);
        }

        $query = Jamaah::whereNotIn('id_jamaah', $subquery);

        if ($departure && $departure->produk_paket) {
            $query->whereRaw('TRIM(produk_paket) = ?', [trim($departure->produk_paket)]);
        }

        if ($departure && $departure->bulan_keberangkatan && $departure->tahun_keberangkatan) {
            $bulan = $departure->bulan_keberangkatan;
            $tahun = $departure->tahun_keberangkatan;

            $query->where(function ($q) use ($bulan, $tahun) {
                $q->whereHas('keberangkatan', function ($subQ) use ($bulan, $tahun) {
                    $subQ->where('bulan_keberangkatan', $bulan)
                        ->where('tahun_keberangkatan', $tahun);
                })
                ->orWhere(function ($subQ) use ($bulan, $tahun) {
                    $subQ->where('bulan_keberangkatan', $bulan)
                        ->where('tahun_keberangkatan', $tahun);
                })
                ->orWhere(function ($subQ) {
                    $subQ->whereNull('bulan_keberangkatan')
                        ->whereNull('tahun_keberangkatan')
                        ->whereDoesntHave('keberangkatan');
                });
            });
        }

        return $query->orderBy('nama_lengkap')->get();
    }

    public function getAllJamaahsForSelection($departureId = null)
    {
        $departure = $departureId ? Departure::find($departureId) : null;

        $subquery = DepartureJamaah::select('id_jamaah')
            ->join('departures', 'departures.id_departure', '=', 'departure_jamaahs.id_departure')
            ->join('status_keberangkatans', 'status_keberangkatans.id_status', '=', 'departures.id_status')
            ->whereIn('status_keberangkatans.nama_status', ['Aktif', 'Berangkat']);

        if ($departureId) {
            $subquery->where('departures.id_departure', '!=', $departureId);
        }

        $query = Jamaah::whereNotIn('id_jamaah', $subquery);

        if ($departure && $departure->produk_paket) {
            $query->whereRaw('TRIM(produk_paket) = ?', [trim($departure->produk_paket)]);
        }

        if ($departure && $departure->bulan_keberangkatan && $departure->tahun_keberangkatan) {
            $bulan = $departure->bulan_keberangkatan;
            $tahun = $departure->tahun_keberangkatan;

            $query->where(function ($q) use ($bulan, $tahun) {
                $q->whereHas('keberangkatan', function ($subQ) use ($bulan, $tahun) {
                    $subQ->where('bulan_keberangkatan', $bulan)
                        ->where('tahun_keberangkatan', $tahun);
                })
                ->orWhere(function ($subQ) use ($bulan, $tahun) {
                    $subQ->where('bulan_keberangkatan', $bulan)
                        ->where('tahun_keberangkatan', $tahun);
                })
                ->orWhere(function ($subQ) {
                    $subQ->whereNull('bulan_keberangkatan')
                        ->whereNull('tahun_keberangkatan')
                        ->whereDoesntHave('keberangkatan');
                });
            });
        }

        return $query->orderByRaw("CASE WHEN status_pembayaran = 'Lunas' THEN 0 ELSE 1 END")
            ->orderBy('nama_lengkap')
            ->get();
    }

    public function getJamaahsByProduk($produkId, $departureId = null)
    {
        $produk = ProdukPaket::find($produkId);
        if (!$produk) return collect();

        $departure = $departureId ? Departure::find($departureId) : null;

        $subquery = DepartureJamaah::select('id_jamaah')
            ->join('departures', 'departures.id_departure', '=', 'departure_jamaahs.id_departure')
            ->join('status_keberangkatans', 'status_keberangkatans.id_status', '=', 'departures.id_status')
            ->whereIn('status_keberangkatans.nama_status', ['Aktif', 'Berangkat']);

        if ($departureId) {
            $subquery->where('departures.id_departure', '!=', $departureId);
        }

        $query = Jamaah::whereRaw('TRIM(produk_paket) = ?', [trim($produk->nama_produk)])
            ->whereNotIn('id_jamaah', $subquery);

        if ($departure && $departure->bulan_keberangkatan && $departure->tahun_keberangkatan) {
            $bulan = $departure->bulan_keberangkatan;
            $tahun = $departure->tahun_keberangkatan;

            $query->where(function ($q) use ($bulan, $tahun) {
                $q->whereHas('keberangkatan', function ($subQ) use ($bulan, $tahun) {
                    $subQ->where('bulan_keberangkatan', $bulan)
                        ->where('tahun_keberangkatan', $tahun);
                })
                ->orWhere(function ($subQ) use ($bulan, $tahun) {
                    $subQ->where('bulan_keberangkatan', $bulan)
                        ->where('tahun_keberangkatan', $tahun);
                })
                ->orWhere(function ($subQ) {
                    $subQ->whereNull('bulan_keberangkatan')
                        ->whereNull('tahun_keberangkatan')
                        ->whereDoesntHave('keberangkatan');
                });
            });
        }

        return $query->orderBy('nama_lengkap')->get();
    }

    public function getProdukOptions()
    {
        return ProdukPaket::where('is_active', true)->orderBy('nama_produk')->get();
    }

    public function getStatusOptions()
    {
        return StatusKeberangkatan::orderBy('nama_status')->get();
    }

    public function getMaskapaiOptions()
    {
        return Maskapai::with('tipePenerbangan')->orderBy('nama_maskapai')->get();
    }

    public function getHotelOptions()
    {
        return Hotel::orderBy('nama_hotel')->get();
    }

    public function recalculateAll()
    {
        $departures = Departure::where('perjalanan_selesai', false)->get();
        foreach ($departures as $departure) {
            $departure->recalculate();
        }
        return $departures;
    }

    public function updateStatus($id, $statusId)
    {
        return DB::transaction(function () use ($id, $statusId) {
            $departure = $this->getById($id);
            $departure->update(['id_status' => $statusId]);
            return $departure->load('statusKeberangkatan');
        });
    }

    public function addJamaah($departureId, $jamaahId, $catatan = null)
    {
        return DB::transaction(function () use ($departureId, $jamaahId, $catatan) {
            $departure = $this->getById($departureId);
            $departure->addJamaah($jamaahId, $catatan);
            return $departure;
        });
    }

    public function removeJamaah($departureId, $jamaahId)
    {
        return DB::transaction(function () use ($departureId, $jamaahId) {
            $departure = Departure::findOrFail($departureId);

            DepartureJamaah::where('id_departure', $departureId)
                ->where('id_jamaah', $jamaahId)
                ->delete();

            $total = DepartureJamaah::where('id_departure', $departureId)->count();
            $departure->jamaah_terdaftar = $total;
            $departure->is_jamaah_complete = $total > 0;
            $departure->save();

            $departure->recalculate();

            return $departure;
        });
    }

    public function updatePaketTourHotel($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $departure = $this->getById($id);

            DeparturePaketTourHotel::where('id_departure', $id)->delete();

            if (!empty($data['paket_tour_hotels'])) {
                foreach ($data['paket_tour_hotels'] as $hotelData) {
                    if (empty($hotelData['id_hotel'])) continue;

                    if (!empty($hotelData['tipe_kamar_ids']) && is_array($hotelData['tipe_kamar_ids'])) {
                        foreach ($hotelData['tipe_kamar_ids'] as $kamarId) {
                            $kamar = Kamar::find($kamarId);
                            if (!$kamar) continue;

                            $jumlahKamar = $hotelData['kamar_jumlah'][$kamarId] ?? 1;
                            $hargaPerMalam = isset($hotelData['kamar_harga'][$kamarId])
                                ? (int) $hotelData['kamar_harga'][$kamarId]
                                : 0;
                            $durasi = $hotelData['kamar_durasi'][$kamarId] ?? 1;
                            $catatan = $hotelData['kamar_catatan'][$kamarId] ?? null;

                            DeparturePaketTourHotel::create([
                                'id_departure' => $id,
                                'id_paket_tour' => $data['id_paket_tour'],
                                'id_hotel' => $hotelData['id_hotel'],
                                'id_kamar' => $kamarId,
                                'urutan' => $hotelData['urutan'] ?? 0,
                                'harga_per_malam' => $hargaPerMalam,
                                'durasi_menginap' => $durasi,
                                'jumlah_kamar' => $jumlahKamar,
                                'tipe_kamar' => $kamar->tipe_kamar,
                                'catatan' => $catatan,
                            ]);
                        }
                    } else {
                        DeparturePaketTourHotel::create([
                            'id_departure' => $id,
                            'id_paket_tour' => $data['id_paket_tour'],
                            'id_hotel' => $hotelData['id_hotel'],
                            'urutan' => $hotelData['urutan'] ?? 0,
                            'harga_per_malam' => $hotelData['harga_per_malam'] ?? 0,
                            'durasi_menginap' => $hotelData['durasi_menginap'] ?? 1,
                            'jumlah_kamar' => $hotelData['jumlah_kamar'] ?? 1,
                            'tipe_kamar' => $hotelData['tipe_kamar'] ?? null,
                            'catatan' => $hotelData['catatan'] ?? null,
                        ]);
                    }
                }
            }

            $departure->recalculate();

            return $departure->load([
                'departurePaketTourHotels.hotel',
                'departurePaketTourHotels.kamar',
                'departurePaketTourHotels.paketTour'
            ]);
        });
    }

    public function getPaketTourHotelsByDeparture($id)
    {
        return DeparturePaketTourHotel::with(['hotel', 'kamar', 'paketTour'])
            ->where('id_departure', $id)
            ->orderBy('urutan')
            ->get();
    }

    public function addPembayaranTakTerduga($departureId, array $data)
    {
        return DB::transaction(function () use ($departureId, $data) {
            $departure = Departure::findOrFail($departureId);

            $pembayaran = $departure->pembayaranTakTerduga()->create([
                'nama_pembayaran' => $data['nama_pembayaran'],
                'total_pembayaran' => (int) $data['total_pembayaran'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            $departure->recalculate();

            return $pembayaran;
        });
    }

    public function removePembayaranTakTerduga($departureId, $pembayaranId)
    {
        return DB::transaction(function () use ($departureId, $pembayaranId) {
            $departure = Departure::findOrFail($departureId);
            $pembayaran = $departure->pembayaranTakTerduga()
                ->where('id_pembayaran_tak_terduga', $pembayaranId)
                ->firstOrFail();

            $pembayaran->delete();

            $departure->recalculate();

            return true;
        });
    }

    public function updatePembayaranTakTerduga($departureId, $pembayaranId, array $data)
    {
        return DB::transaction(function () use ($departureId, $pembayaranId, $data) {
            $departure = Departure::findOrFail($departureId);
            $pembayaran = $departure->pembayaranTakTerduga()
                ->where('id_pembayaran_tak_terduga', $pembayaranId)
                ->firstOrFail();

            $pembayaran->update([
                'nama_pembayaran' => $data['nama_pembayaran'] ?? $pembayaran->nama_pembayaran,
                'total_pembayaran' => isset($data['total_pembayaran']) ? (int) $data['total_pembayaran'] : $pembayaran->total_pembayaran,
                'keterangan' => $data['keterangan'] ?? $pembayaran->keterangan,
            ]);

            $departure->recalculate();

            return $pembayaran;
        });
    }

    public function getSyncCandidates($departureId)
{
    $departure = Departure::findOrFail($departureId);

    $currentIds = DepartureJamaah::where('id_departure', $departureId)
        ->pluck('id_jamaah')
        ->toArray();

    // Jamaah yang sudah ada di departure LAIN berstatus Aktif/Berangkat
    $busy = DepartureJamaah::select('departure_jamaahs.id_jamaah as id_jamaah', 'departures.nama_keberangkatan')
        ->join('departures', 'departures.id_departure', '=', 'departure_jamaahs.id_departure')
        ->join('status_keberangkatans', 'status_keberangkatans.id_status', '=', 'departures.id_status')
        ->where('departures.id_departure', '!=', $departureId)
        ->whereIn('status_keberangkatans.nama_status', ['Aktif', 'Berangkat'])
        ->get()
        ->keyBy('id_jamaah');

    $produk = mb_strtolower(trim((string) $departure->produk_paket));
    $bulan  = $departure->bulan_keberangkatan ? (int) $departure->bulan_keberangkatan : null;
    $tahun  = $departure->tahun_keberangkatan ? (int) $departure->tahun_keberangkatan : null;

    $query = Jamaah::with('keberangkatan')->whereNotIn('id_jamaah', $currentIds);

    if ($produk !== '') {
        $query->whereRaw('LOWER(TRIM(produk_paket)) = ?', [$produk]);
    }

    $eligible = [];
    $excluded = [];

    foreach ($query->orderBy('nama_lengkap')->get() as $j) {
        // 1. Sudah di departure lain?
        if ($busy->has($j->id_jamaah)) {
            $excluded[] = [
                'nama'   => $j->nama_lengkap,
                'alasan' => 'Sudah terdaftar di "' . $busy[$j->id_jamaah]->nama_keberangkatan . '" (Aktif/Berangkat)',
            ];
            continue;
        }

        // 2. Cek bulan/tahun (hanya jika departure memakai filter bulan/tahun)
        if ($bulan && $tahun) {
            $cocok = false;

            if ((int) $j->bulan_keberangkatan === $bulan && (int) $j->tahun_keberangkatan === $tahun) {
                $cocok = true;
            }

            foreach ($j->keberangkatan as $k) {
                $b = (int) ($k->pivot->bulan_keberangkatan ?? $k->bulan_keberangkatan ?? 0);
                $t = (int) ($k->pivot->tahun_keberangkatan ?? $k->tahun_keberangkatan ?? 0);
                if ($b === $bulan && $t === $tahun) {
                    $cocok = true;
                    break;
                }
            }

            // bulan/tahun belum diisi sama sekali -> tetap diloloskan
            if (!$cocok && empty($j->bulan_keberangkatan) && empty($j->tahun_keberangkatan)) {
                $cocok = true;
            }

            if (!$cocok) {
                $excluded[] = [
                    'nama'   => $j->nama_lengkap,
                    'alasan' => 'Bulan/tahun tidak cocok (jamaah: ' . ($j->bulan_keberangkatan ?: '-') . '/' . ($j->tahun_keberangkatan ?: '-') .
                                ', departure: ' . $bulan . '/' . $tahun . ')',
                ];
                continue;
            }
        }

        $eligible[] = [
            'id_jamaah'         => $j->id_jamaah,
            'nama_lengkap'      => $j->nama_lengkap,
            'produk_paket'      => $j->produk_paket,
            'status_pembayaran' => $j->status_pembayaran,
            'total_dibayar'     => (int) ($j->total_dibayar ?? 0),
        ];
    }

    return ['eligible' => $eligible, 'excluded' => $excluded];
}

    // ==========================================
    // LOCK: PERJALANAN SELESAI
    // ==========================================

    public function markPerjalananSelesai($id, $userId = null)
    {
        return DB::transaction(function () use ($id, $userId) {
            $departure = Departure::findOrFail($id);

            if ($departure->perjalanan_selesai) {
                throw new \Exception('Perjalanan sudah ditandai selesai.');
            }

            $departure->update([
                'perjalanan_selesai'    => true,
                'perjalanan_selesai_at' => now(),
                'perjalanan_selesai_by' => $userId,
            ]);

            return $departure->fresh();
        });
    }

    public function batalkanPerjalananSelesai($id)
    {
        return DB::transaction(function () use ($id) {
            $departure = Departure::findOrFail($id);

            $departure->update([
                'perjalanan_selesai'    => false,
                'perjalanan_selesai_at' => null,
                'perjalanan_selesai_by' => null,
            ]);

            return $departure->fresh();
        });
    }
}
