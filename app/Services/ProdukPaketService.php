<?php

namespace App\Services;

use App\Models\PaketTour;
use App\Models\ProdukHargaBulanan;
use App\Models\ProdukKeberangkatan;
use App\Models\ProdukPaket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProdukPaketService
{
  public function getAll(array $filters = [])
{
    $query = ProdukPaket::with('paketTour', 'hargaBulanan', 'keberangkatan');

    // Filter kategori (exact match)
    if (!empty($filters['kategori'])) {
        $query->where('kategori', $filters['kategori']);
    }

    // Filter include_tur (boolean)
    if (isset($filters['include_tur']) && $filters['include_tur'] !== '') {
        $query->where('include_tur', (bool) $filters['include_tur']);
    }

    // Filter search (LIKE multi-kolom)
    if (!empty($filters['search'])) {
        $search = $filters['search'];
        $query->where(function ($q) use ($search) {
            $q->where('nama_produk', 'like', "%{$search}%")
              ->orWhere('kategori', 'like', "%{$search}%");
        });
    }

    // Filter bulan keberangkatan (via relasi whereHas)
    if (!empty($filters['bulan_keberangkatan'])) {
        $query->whereHas('keberangkatan', function ($q) use ($filters) {
            $q->where('bulan', $filters['bulan_keberangkatan']);
        });
    }

    // Filter tahun keberangkatan (via relasi whereHas)
    if (!empty($filters['tahun_keberangkatan'])) {
        $query->whereHas('keberangkatan', function ($q) use ($filters) {
            $q->where('tahun', $filters['tahun_keberangkatan']);
        });
    }

    return $query->orderBy('created_at', 'desc')->paginate(10);
}

/**
 * Ambil daftar kategori unik (untuk dropdown filter)
 */
public function getKategoriList()
{
    return ProdukPaket::query()
        ->whereNotNull('kategori')
        ->where('kategori', '!=', '')
        ->distinct()
        ->orderBy('kategori', 'asc')
        ->pluck('kategori');
}

    public function getById($id)
    {
        return ProdukPaket::with('paketTour', 'hargaBulanan', 'keberangkatan')->findOrFail($id);
    }

    public function getByIdWithRelations($id)
    {
        return ProdukPaket::with([
            'paketTour',
            'paketTour.hotels',
            'hargaBulanan',
            'keberangkatan' => fn($q) => $q->orderBy('tahun')->orderBy('bulan'),
            'keberangkatan.hargas' => fn($q) => $q->orderBy('tahun')->orderBy('bulan')->orderBy('kota_asal_id'),
            'keberangkatan.hargas.kotaAsal',
        ])->findOrFail($id);
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $keberangkatanData = $data['keberangkatan'] ?? [];
            unset($data['keberangkatan']);

            $data = $this->prepareProdukData($data);
            $data['total_harga'] = 0;

            $produk = ProdukPaket::create($data);

            $this->syncKeberangkatan($produk, $keberangkatanData);

            return $produk->fresh();
        });
    }

    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $produk = $this->getById($id);

            $keberangkatanData = $data['keberangkatan'] ?? [];
            unset($data['keberangkatan']);

            $data = $this->prepareProdukData($data);

            $produk->update($data);

            $this->syncKeberangkatan($produk, $keberangkatanData);

            return $produk->fresh();
        });
    }

    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $produk = $this->getById($id);
            $nama = $produk->nama_produk;

            foreach ($produk->hargaBulanan as $harga) {
                $this->deleteFlyer($harga->flyer);
            }

            $produk->hargaBulanan()->delete();
            $produk->keberangkatan()->delete();
            $produk->delete();

            return $nama;
        });
    }

    public function toggleStatus($id)
    {
        return DB::transaction(function () use ($id) {
            $produk = $this->getById($id);
            $produk->is_active = !$produk->is_active;
            $produk->save();

            return [
                'nama'      => $produk->nama_produk,
                'status'    => $produk->is_active ? 'diaktifkan' : 'dinonaktifkan',
                'is_active' => $produk->is_active,
            ];
        });
    }

    public function getPaketTourInfo($id)
    {
        $paketTour = PaketTour::with('hotels')->find($id);
        if (!$paketTour) {
            return null;
        }

        return [
            'durasi_hari'       => $paketTour->durasi_hari ?? 0,
            'kota_tujuan'       => $paketTour->kota_tujuan,
            'negara'            => $paketTour->negara,
            'deskripsi'         => $paketTour->deskripsi,
            'total_harga_hotel' => $paketTour->total_harga_hotel_formatted ?? 'Rp 0',
        ];
    }

    public function storeFlyer(UploadedFile $file): string
    {
        return $file->storeAs(
            'produk-flyers',
            uniqid() . '_' . $file->getClientOriginalName(),
            'public'
        );
    }

    public function deleteFlyer(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    protected function prepareProdukData(array $data): array
    {
        $data['include_tur'] = $data['include_tur'] ?? false;
        $data['is_active']   = $data['is_active'] ?? true;

        if (!$data['include_tur']) {
            $data['paket_tour_id'] = null;
        }

        $data['durasi_tour'] = 0;
        if ($data['include_tur'] && !empty($data['paket_tour_id'])) {
            $paketTour = PaketTour::find($data['paket_tour_id']);
            if ($paketTour) {
                $data['durasi_tour'] = (int) ($paketTour->durasi_hari ?? 0);
            }
        }

        $data['durasi_hari'] = (int) ($data['durasi_perjalanan'] ?? 0)
            + (int) ($data['durasi_mekkah'] ?? 0)
            + (int) ($data['durasi_madinah'] ?? 0)
            + (int) ($data['durasi_tour'] ?? 0);

        return $data;
    }

    /**
     * Sinkronkan keberangkatan + periodes[].kotas[] -> harga flat.
     *
     * Struktur input:
     *   keberangkatan[i][bulan], [tahun], [is_active]
     *   keberangkatan[i][periodes][p][bulan], [tahun]
     *   keberangkatan[i][periodes][p][kotas][k][id], [kota_asal_id], [harga], [kuota], [flyer], [is_active]
     */
    protected function syncKeberangkatan(ProdukPaket $produk, array $items): void
    {
        $existing = $produk->keberangkatan()->with('hargas')->get()->keyBy('id');
        $keepIds  = [];

        foreach ($items as $item) {
            $attrs = [
                'bulan'     => (int) $item['bulan'],
                'tahun'     => (int) $item['tahun'],
                'is_active' => !empty($item['is_active']),
            ];

            $keb = !empty($item['id']) ? $existing->get((int) $item['id']) : null;

            if ($keb) {
                $keb->update($attrs);
            } else {
                $keb = ProdukKeberangkatan::create($attrs + ['produk_paket_id' => $produk->id_produk]);
                $keb->setRelation('hargas', collect());
            }

            $keepIds[] = $keb->id;

            // Flatten periodes[].kotas[] jadi baris harga
            $flatRows = [];
            foreach (($item['periodes'] ?? []) as $periode) {
                foreach (($periode['kotas'] ?? []) as $kota) {
                    $flatRows[] = [
                        'id'           => $kota['id'] ?? null,
                        'bulan'        => $periode['bulan'],
                        'tahun'        => $periode['tahun'],
                        'kota_asal_id' => $kota['kota_asal_id'],
                        'harga'        => $kota['harga'],
                        'kuota'        => $kota['kuota'] ?? 0,
                        'is_active'    => $kota['is_active'] ?? false,
                        'flyer'        => $kota['flyer'] ?? null,
                    ];
                }
            }

            $this->syncHarga($produk, $keb, $flatRows);
        }

        foreach ($existing as $id => $keb) {
            if (!in_array($id, $keepIds)) {
                foreach ($keb->hargas as $harga) {
                    $this->deleteFlyer($harga->flyer);
                }
                $keb->hargas()->delete();
                $keb->delete();
            }
        }
    }

    protected function syncHarga(ProdukPaket $produk, ProdukKeberangkatan $keb, array $rows): void
    {
        $existing = $keb->hargas->keyBy('id');
        $keepIds  = [];

        foreach ($rows as $row) {
            $attrs = [
                'produk_paket_id'  => $produk->id_produk,
                'keberangkatan_id' => $keb->id,
                'kota_asal_id'     => (int) $row['kota_asal_id'],
                'bulan'            => (int) $row['bulan'],
                'tahun'            => (int) $row['tahun'],
                'harga'            => (int) $row['harga'],
                'kuota'            => (int) ($row['kuota'] ?? 0),
                'is_active'        => !empty($row['is_active']),
            ];

            $harga = !empty($row['id']) ? $existing->get((int) $row['id']) : null;

            if (($row['flyer'] ?? null) instanceof UploadedFile) {
                if ($harga) {
                    $this->deleteFlyer($harga->flyer);
                }
                $attrs['flyer'] = $this->storeFlyer($row['flyer']);
            }

            if ($harga) {
                $harga->update($attrs);
            } else {
                $harga = ProdukHargaBulanan::create($attrs);
            }

            $keepIds[] = $harga->id;
        }

        foreach ($existing as $id => $harga) {
            if (!in_array($id, $keepIds)) {
                $this->deleteFlyer($harga->flyer);
                $harga->delete();
            }
        }
    }
}
