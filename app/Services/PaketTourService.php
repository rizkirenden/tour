<?php

namespace App\Services;

use App\Models\PaketTour;
use App\Models\HotelPaketTour;
use Illuminate\Support\Facades\DB;

class PaketTourService
{
    public function getAll(array $filters = [])
    {
        $query = PaketTour::query();

        // Filter negara (exact match)
        if (!empty($filters['negara'])) {
            $query->where('negara', $filters['negara']);
        }

        // Filter durasi (exact match)
        if (!empty($filters['durasi'])) {
            $query->where('durasi_hari', $filters['durasi']);
        }

        // Filter search (LIKE multi-kolom)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('kota_tujuan', 'like', "%{$search}%")
                  ->orWhere('negara', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        return $query->with('hotels')->orderBy('created_at', 'desc')->paginate(10);
    }

    /**
     * Ambil daftar negara unik (untuk dropdown filter)
     */
    public function getNegaraList()
    {
        return PaketTour::query()
            ->whereNotNull('negara')
            ->where('negara', '!=', '')
            ->distinct()
            ->orderBy('negara', 'asc')
            ->pluck('negara');
    }

    /**
     * Ambil daftar durasi unik (untuk dropdown filter)
     */
    public function getDurasiList()
    {
        return PaketTour::query()
            ->whereNotNull('durasi_hari')
            ->distinct()
            ->orderBy('durasi_hari', 'asc')
            ->pluck('durasi_hari');
    }

    public function getById($id)
    {
        return PaketTour::findOrFail($id);
    }

    public function getByIdWithHotels($id)
    {
        return PaketTour::with(['hotels' => function ($query) {
            $query->orderBy('hotel_paket_tour.urutan');
        }])->findOrFail($id);
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            unset($data['hotels']);
            return PaketTour::create($data);
        });
    }

    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $paketTour = $this->getById($id);
            unset($data['hotels']);
            $paketTour->update($data);
            return $paketTour->fresh();
        });
    }

    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $paketTour = $this->getById($id);
            $nama = $paketTour->kota_tujuan ?? 'Paket';
            $paketTour->delete();
            return $nama;
        });
    }

    public function syncHotels($paketTourId, array $hotels)
    {
        return DB::transaction(function () use ($paketTourId, $hotels) {
            HotelPaketTour::where('id_paket_tour', $paketTourId)->delete();

            foreach ($hotels as $hotel) {
                if (!empty($hotel['id_hotel'])) {
                    HotelPaketTour::create([
                        'id_paket_tour' => $paketTourId,
                        'id_hotel' => $hotel['id_hotel'],
                        'urutan' => $hotel['urutan'] ?? 0,
                    ]);
                }
            }

            return true;
        });
    }

    public function getPaketTourOptions()
    {
        return PaketTour::orderBy('kota_tujuan')
            ->get(['id_paket_tour', 'kota_tujuan', 'negara', 'durasi_hari']);
    }
}
