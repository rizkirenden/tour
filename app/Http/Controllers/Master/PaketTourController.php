<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\PaketTourService;
use App\Models\Hotel;
use Illuminate\Http\Request;

class PaketTourController extends Controller
{
    protected $service;

    public function __construct(PaketTourService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        // 1. Whitelist filter
        $filters = $request->only(['search', 'negara', 'durasi']);
        $data = $this->service->getAll($filters);

        // 2. Opsi dropdown negara (distinct dari DB)
        $negaraList = $this->service->getNegaraList();

        // 3. Handle AJAX (partial table)
        if ($request->ajax()) {
            return view('paket-tours.table', compact('data', 'negaraList'));
        }

        return view('paket-tours.index', compact('data', 'negaraList'));
    }

    public function create()
    {
        $hotels = Hotel::orderBy('nama_hotel')->get();
        return view('paket-tours.create', compact('hotels'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kota_tujuan' => 'nullable|string|max:50',
            'negara' => 'nullable|string|max:50',
            'durasi_hari' => 'nullable|integer|min:1',
            'deskripsi' => 'nullable|string',
            'hotels' => 'nullable|array',
            'hotels.*.id_hotel' => 'nullable|exists:hotels,id_hotel',
            'hotels.*.urutan' => 'nullable|integer|min:0',
        ]);

        $paketTour = $this->service->create($validated);

        // Filter hotels yang memiliki id_hotel (tidak kosong)
        $hotels = [];
        if ($request->has('hotels') && is_array($request->hotels)) {
            foreach ($request->hotels as $hotel) {
                if (!empty($hotel['id_hotel'])) {
                    $hotels[] = $hotel;
                }
            }
        }

        if (!empty($hotels)) {
            $this->service->syncHotels($paketTour->id_paket_tour, $hotels);
        }

        return redirect()->route('master.paket-tour.index')
            ->with('success', "Paket umroh plus '{$paketTour->kota_tujuan}' berhasil ditambahkan!");
    }

    public function show($id)
    {
        $paketTour = $this->service->getByIdWithHotels($id);
        return view('paket-tours.show', compact('paketTour'));
    }

    public function edit($id)
    {
        $paketTour = $this->service->getByIdWithHotels($id);
        $hotels = Hotel::orderBy('nama_hotel')->get();
        return view('paket-tours.edit', compact('paketTour', 'hotels'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'kota_tujuan' => 'nullable|string|max:50',
            'negara' => 'nullable|string|max:50',
            'durasi_hari' => 'nullable|integer|min:1',
            'deskripsi' => 'nullable|string',
            'hotels' => 'nullable|array',
            'hotels.*.id_hotel' => 'nullable|exists:hotels,id_hotel',
            'hotels.*.urutan' => 'nullable|integer|min:0',
        ]);

        $paketTour = $this->service->update($id, $validated);

        // Filter hotels yang memiliki id_hotel (tidak kosong)
        $hotels = [];
        if ($request->has('hotels') && is_array($request->hotels)) {
            foreach ($request->hotels as $hotel) {
                if (!empty($hotel['id_hotel'])) {
                    $hotels[] = $hotel;
                }
            }
        }

        // Update relasi hotel
        if (!empty($hotels)) {
            $this->service->syncHotels($id, $hotels);
        } else {
            $this->service->syncHotels($id, []); // Hapus semua hotel jika tidak ada
        }

        return redirect()->route('master.paket-tour.index')
            ->with('success', "Paket umroh plus '{$paketTour->kota_tujuan}' berhasil diperbarui!");
    }

    public function destroy($id)
    {
        try {
            $nama = $this->service->delete($id);
            return redirect()->route('master.paket-tour.index')
                ->with('success', "Paket umroh plus '{$nama}' berhasil dihapus!");
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menghapus paket umroh plus: ' . $e->getMessage());
        }
    }
}
