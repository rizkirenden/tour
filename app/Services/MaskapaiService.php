<?php

namespace App\Services;

use App\Models\Maskapai;
use App\Models\MaskapaiTipePenerbangan;
use Illuminate\Support\Facades\DB;

class MaskapaiService
{
    public function getAll(array $filters = [])
    {
        $query = Maskapai::with('tipePenerbangan');

        // Filter tipe penerbangan (via relasi whereHas)
        if (!empty($filters['tipe_penerbangan'])) {
            $tipe = $filters['tipe_penerbangan'];
            $query->whereHas('tipePenerbangan', function ($q) use ($tipe) {
                $q->where('tipe_penerbangan', $tipe);
            });
        }

        // Filter search (LIKE)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nama_maskapai', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('nama_maskapai', 'asc')->paginate(10);
    }

    public function getById($id)
    {
        return Maskapai::with('tipePenerbangan')->findOrFail($id);
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $tipeList = $data['tipe_penerbangan'] ?? [];
            unset($data['tipe_penerbangan']);

            $maskapai = Maskapai::create($data);

            if (!empty($tipeList)) {
                foreach ($tipeList as $tipe) {
                    MaskapaiTipePenerbangan::create([
                        'id_maskapai' => $maskapai->id_maskapai,
                        'tipe_penerbangan' => $tipe
                    ]);
                }
            }

            return $maskapai->load('tipePenerbangan');
        });
    }

    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $maskapai = $this->getById($id);

            $tipeList = $data['tipe_penerbangan'] ?? [];
            unset($data['tipe_penerbangan']);

            $maskapai->update($data);

            MaskapaiTipePenerbangan::where('id_maskapai', $id)->delete();

            if (!empty($tipeList)) {
                foreach ($tipeList as $tipe) {
                    MaskapaiTipePenerbangan::create([
                        'id_maskapai' => $id,
                        'tipe_penerbangan' => $tipe
                    ]);
                }
            }

            return $maskapai->load('tipePenerbangan');
        });
    }

    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $maskapai = $this->getById($id);
            $nama = $maskapai->nama_maskapai;

            MaskapaiTipePenerbangan::where('id_maskapai', $id)->delete();
            $maskapai->delete();

            return $nama;
        });
    }

    public function getTipeOptions()
    {
        return [
            'Domestik' => 'Domestik',
            'Internasional' => 'Internasional',
        ];
    }
}
