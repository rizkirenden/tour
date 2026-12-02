<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\ProdukPaketController;
use App\Http\Controllers\Master\MetodePembayaranController;
use App\Http\Controllers\Master\KategoriPengeluaranController;
use App\Http\Controllers\Master\StatusKeberangkatanController;
use App\Http\Controllers\Master\JenisTransaksiController;
use App\Http\Controllers\Master\HotelController;
use App\Http\Controllers\Master\KotaAsalController;
use App\Http\Controllers\Master\MaskapaiController;
use App\Http\Controllers\Master\DiskonController;
use App\Http\Controllers\Master\PerlengkapanController;
use App\Http\Controllers\Master\PaketHotelController;
use App\Http\Controllers\Master\PaketTourController;
use App\Http\Controllers\Transaksional\JamaahController;
use App\Http\Controllers\Transaksional\KeluargaController;
use App\Http\Controllers\Transaksional\DepartureController;
use App\Http\Controllers\Master\DokumenController;
use App\Http\Controllers\Transaksional\RekapKeuanganController;
use App\Http\Controllers\Transaksional\RekapPembayaranController;
use App\Http\Controllers\Master\JenisPembayaranController;
use App\Http\Controllers\Master\AgentController;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// ============================================
// MASTER DATA ROUTES
// ============================================
Route::prefix('master')->name('master.')->group(function () {
    Route::resource('produk', ProdukPaketController::class);
    Route::patch('produk/{id}/toggle-status', [ProdukPaketController::class, 'toggleStatus'])->name('produk.toggle-status');
    Route::get('get-paket-tour-info/{id}', [ProdukPaketController::class, 'getPaketTourInfo'])->name('get-paket-tour-info');
    Route::patch('produk/{id}/update-status-keberangkatan', [ProdukPaketController::class, 'updateStatusKeberangkatan'])->name('produk.update-status-keberangkatan');

    Route::get('dokumen', [DokumenController::class, 'index'])->name('dokumen.index');
    Route::post('dokumen/upload', [DokumenController::class, 'upload'])->name('dokumen.upload');
    Route::delete('dokumen/delete/{id}', [DokumenController::class, 'delete'])->name('dokumen.delete');

    Route::post('produk/{produkId}/harga-bulanan', [ProdukPaketController::class, 'storeHargaBulanan'])->name('produk.harga-bulanan.store');
    Route::put('produk/harga-bulanan/{hargaId}', [ProdukPaketController::class, 'updateHargaBulanan'])->name('produk.harga-bulanan.update');
    Route::delete('produk/harga-bulanan/{hargaId}', [ProdukPaketController::class, 'destroyHargaBulanan'])->name('produk.harga-bulanan.destroy');
    Route::patch('produk/harga-bulanan/{hargaId}/toggle', [ProdukPaketController::class, 'toggleHargaBulanan'])->name('produk.harga-bulanan.toggle');

    Route::post('produk/{produkId}/keberangkatan', [ProdukPaketController::class, 'storeKeberangkatan'])->name('produk.keberangkatan.store');
    Route::delete('keberangkatan/{keberangkatanId}', [ProdukPaketController::class, 'destroyKeberangkatan'])->name('produk.keberangkatan.destroy');
    Route::patch('keberangkatan/{keberangkatanId}/toggle', [ProdukPaketController::class, 'toggleKeberangkatan'])->name('produk.keberangkatan.toggle');

    Route::resource('metode-pembayaran', MetodePembayaranController::class);
    Route::patch('metode-pembayaran/{id}/toggle-status', [MetodePembayaranController::class, 'toggleStatus'])->name('metode-pembayaran.toggle-status');

    Route::resource('hotel', HotelController::class);
    Route::prefix('hotel/{hotelId}/kamar')->name('hotel.kamar.')->group(function () {
        Route::get('/', [HotelController::class, 'kamarIndex'])->name('index');
        Route::post('/', [HotelController::class, 'kamarStore'])->name('store');
        Route::put('/{kamarId}', [HotelController::class, 'kamarUpdate'])->name('update');
        Route::delete('/{kamarId}', [HotelController::class, 'kamarDestroy'])->name('destroy');
    });

    Route::resource('kategori-pengeluaran', KategoriPengeluaranController::class);
    Route::resource('status-keberangkatan', StatusKeberangkatanController::class);
    Route::resource('jenis-transaksi', JenisTransaksiController::class);
    Route::patch('jenis-transaksi/{id}/toggle-status', [JenisTransaksiController::class, 'toggleStatus'])->name('jenis-transaksi.toggle-status');

    Route::resource('kota-asal', KotaAsalController::class);
    Route::resource('maskapai', MaskapaiController::class);
    Route::resource('diskon', DiskonController::class);
    Route::post('diskon/{id}/reset', [DiskonController::class, 'resetDiskon'])->name('diskon.reset');
    Route::get('diskon/{id}/riwayat', [DiskonController::class, 'riwayat'])->name('diskon.riwayat');
    Route::resource('perlengkapan', PerlengkapanController::class);
    Route::resource('paket-hotel', PaketHotelController::class);
    Route::resource('paket-tour', PaketTourController::class);
    Route::resource('jenis-pembayaran', JenisPembayaranController::class)->parameters(['jenis-pembayaran' => 'jenis_pembayaran']);

    Route::resource('agent', AgentController::class);
});

// ============================================
// TRANSAKSIONAL ROUTES
// ============================================
Route::prefix('transaksional')->name('transaksional.')->group(function () {

    // ==========================================
    // KELUARGA - AJAX ROUTES (SEBELUM resource!)
    // ==========================================
    Route::get('keluarga/keberangkatan-by-produk', [KeluargaController::class, 'getKeberangkatanByProduk'])
        ->name('keluarga.keberangkatan-by-produk');
    Route::get('keluarga/harga-produk-by-bulan', [KeluargaController::class, 'getHargaProdukByBulan'])
        ->name('keluarga.harga-produk-by-bulan');

    // AJAX get kamar by hotel — fitur upgrade hotel keluarga
    Route::get('keluarga/get-kamars-by-hotel/{idHotel}', [KeluargaController::class, 'getKamarsByHotel'])
        ->name('keluarga.get-kamars-by-hotel');

    // ==========================================
    // KELUARGA - ACTION ROUTES (SEBELUM resource!)
    // ==========================================
    Route::delete('keluarga/transaksi/{idTransaksi}', [KeluargaController::class, 'hapusTransaksi'])
        ->name('keluarga.hapus-transaksi');

    Route::get('keluarga/{id}/pembayaran', [KeluargaController::class, 'pembayaran'])->name('keluarga.pembayaran');
    Route::post('keluarga/{id}/bayar', [KeluargaController::class, 'bayar'])->name('keluarga.bayar');
    Route::get('keluarga/{id}/cetak-pembayaran', [KeluargaController::class, 'cetakPembayaran'])->name('keluarga.cetak_pembayaran');
    Route::post('keluarga/{id}/proses-refund', [KeluargaController::class, 'prosesRefund'])->name('keluarga.proses-refund');

        // FLOW baru Keluarga: Produk -> Bulan -> Periode Harga -> Kota -> Harga
    Route::get('keluarga/flow/bulan',         [KeluargaController::class, 'flowBulan'])->name('keluarga.flow.bulan');
    Route::get('keluarga/flow/periode-harga', [KeluargaController::class, 'flowPeriodeHarga'])->name('keluarga.flow.periode-harga');
    Route::get('keluarga/flow/kota',          [KeluargaController::class, 'flowKota'])->name('keluarga.flow.kota');
    Route::get('keluarga/flow/harga',         [KeluargaController::class, 'flowHarga'])->name('keluarga.flow.harga');

    // ==========================================
    // KELUARGA - RESOURCE
    // ==========================================
    Route::resource('keluarga', KeluargaController::class);

    // ==========================================
    // JAMAAH - AJAX ROUTES (SEBELUM resource!)
    // ==========================================
    Route::get('get-harga-produk-by-bulan', [JamaahController::class, 'getHargaProdukByBulan'])
        ->name('get-harga-produk-by-bulan');

    Route::get('jamaah/keberangkatan-by-produk', [JamaahController::class, 'getKeberangkatanByProduk'])
        ->name('jamaah.keberangkatan-by-produk');

    // AJAX get kamar by hotel — fitur upgrade hotel Jamaah
    Route::get('jamaah/get-kamars-by-hotel/{idHotel}', [JamaahController::class, 'getKamarsByHotel'])
        ->name('jamaah.get-kamars-by-hotel');

    // ==========================================
    // JAMAAH - PEMBAYARAN ROUTES
    // ==========================================
    Route::get('jamaah/{id}/pembayaran', [JamaahController::class, 'pembayaran'])->name('jamaah.pembayaran');
    Route::post('jamaah/{id}/bayar', [JamaahController::class, 'bayar'])->name('jamaah.bayar');
    Route::delete('jamaah/bukti/{id}', [JamaahController::class, 'hapusBukti'])->name('jamaah.hapus-bukti');
    Route::delete('jamaah/transaksi/{id}', [JamaahController::class, 'hapusTransaksi'])->name('jamaah.hapus-transaksi');
    Route::get('jamaah/{id}/cetak-pdf', [JamaahController::class, 'cetakPdfRiwayat'])->name('jamaah.cetak-pdf');
    Route::post('jamaah/{id}/proses-refund', [JamaahController::class, 'prosesRefund'])->name('jamaah.proses-refund');
    Route::get('jamaah/{id}/cetak-rekomendasi-passport', [JamaahController::class, 'cetakPdfRekomendasiPassport'])
        ->name('jamaah.cetak-rekomendasi-passport');

    // ==========================================
    // JAMAAH - RESOURCE
    // ==========================================
    Route::resource('jamaah', JamaahController::class);

Route::get('jamaah/flow/produk',        [JamaahController::class, 'flowProduk'])->name('jamaah.flow.produk');
Route::get('jamaah/flow/bulan',         [JamaahController::class, 'flowBulan'])->name('jamaah.flow.bulan');
Route::get('jamaah/flow/periode-harga', [JamaahController::class, 'flowPeriodeHarga'])->name('jamaah.flow.periode-harga');
Route::get('jamaah/flow/kota',          [JamaahController::class, 'flowKota'])->name('jamaah.flow.kota');
Route::get('jamaah/flow/harga',         [JamaahController::class, 'flowHarga'])->name('jamaah.flow.harga');
    // ==========================================
    // DEPARTURE
    // ==========================================
    Route::resource('departure', DepartureController::class);

    // ---- PRINT MANIFEST (HARUS SEBELUM wildcard /{id}) ----
    Route::get('departure/{id}/manifest', [DepartureController::class, 'printManifest'])
        ->name('departure.manifest');

         // ---- EXPORT EXCEL SIKOPAT ----
    Route::get('departure/{id}/excel-sikopat', [DepartureController::class, 'exportExcelSikopat'])
        ->name('departure.excel-sikopat');

    Route::post('departure/{id}/add-jamaah', [DepartureController::class, 'addJamaah'])
        ->name('departure.add-jamaah');
    Route::delete('departure/{departureId}/remove-jamaah/{jamaahId}', [DepartureController::class, 'removeJamaah'])
        ->name('departure.remove-jamaah');
    Route::put('departure/{id}/update-jamaah', [DepartureController::class, 'updateJamaah'])
        ->name('departure.update-jamaah');

    Route::put('departure/{id}/update-maskapai', [DepartureController::class, 'updateMaskapai'])
        ->name('departure.update-maskapai');

    Route::put('departure/{id}/update-hotel', [DepartureController::class, 'updateHotel'])
        ->name('departure.update-hotel');

    // ==========================================
    // HARGA ASLI UPGRADE HOTEL
    // ==========================================
    Route::post('departure/{id}/harga-asli-upgrade', [DepartureController::class, 'updateHargaAsliUpgrade'])
        ->name('departure.update-harga-asli-upgrade');

    // ==========================================
    // PEMBAYARAN TAK TERDUGA
    // ==========================================
    Route::post('departure/{id}/pembayaran-tak-terduga', [DepartureController::class, 'storePembayaranTakTerduga'])
        ->name('departure.store-pembayaran-tak-terduga');
    Route::put('departure/{departureId}/pembayaran-tak-terduga/{pembayaranId}', [DepartureController::class, 'updatePembayaranTakTerduga'])
        ->name('departure.update-pembayaran-tak-terduga');
    Route::delete('departure/{departureId}/pembayaran-tak-terduga/{pembayaranId}', [DepartureController::class, 'removePembayaranTakTerduga'])
        ->name('departure.remove-pembayaran-tak-terduga');

    // ==========================================
    // PERLENGKAPAN
    // ==========================================
    Route::put('departure/{id}/update-perlengkapan', [DepartureController::class, 'updatePerlengkapan'])
        ->name('departure.update-perlengkapan');
    Route::delete('departure/{departureId}/remove-perlengkapan/{departurePerlengkapanId}', [DepartureController::class, 'removePerlengkapan'])
        ->name('departure.remove-perlengkapan');
    Route::patch('departure/{departureId}/toggle-perlengkapan/{departurePerlengkapanId}', [DepartureController::class, 'togglePerlengkapan'])
        ->name('departure.toggle-perlengkapan');
    Route::get('get-perlengkapan-detail/{perlengkapanId}', [DepartureController::class, 'getPerlengkapanDetail'])
        ->name('get-perlengkapan-detail');

    // ---- Status Jamaah Perlengkapan (single toggle - AJAX) ----
    Route::post('departure/perlengkapan-status-jamaah/{departurePerlengkapanId}/{jamaahId}/ajax', [DepartureController::class, 'updatePerlengkapanStatusJamaahAjax'])
        ->name('departure.update-perlengkapan-status-jamaah-ajax');

    // ---- Status Jamaah Perlengkapan (single toggle - form lama) ----
    Route::patch('departure/update-perlengkapan-status-jamaah/{departurePerlengkapanId}/{jamaahId}', [DepartureController::class, 'updatePerlengkapanStatusJamaah'])
        ->name('departure.update-perlengkapan-status-jamaah');

    // ---- Bulk update status jamaah Perlengkapan ----
    Route::post('departure/{departureId}/perlengkapan/{departurePerlengkapanId}/status-jamaah-bulk', [DepartureController::class, 'bulkUpdatePerlengkapanStatusJamaah'])
        ->name('departure.bulk-update-perlengkapan-status-jamaah');

    // ==========================================
    // JENIS TRANSAKSI
    // ==========================================
    Route::put('departure/{id}/jenis-transaksi', [DepartureController::class, 'updateJenisTransaksi'])
        ->name('departure.update-jenis-transaksi');
    Route::delete('departure/{departureId}/jenis-transaksi/{jenisTransaksiId}', [DepartureController::class, 'removeJenisTransaksi'])
        ->name('departure.remove-jenis-transaksi');
    Route::patch('departure/{departureId}/jenis-transaksi/{jenisTransaksiId}/harga', [DepartureController::class, 'updateJenisTransaksiHarga'])
        ->name('departure.update-jenis-transaksi-harga');

    // ---- Status Jamaah Jenis Transaksi (single toggle - AJAX) ----
    Route::post('departure/jenis-transaksi-status-jamaah/{departureJenisTransaksiId}/{jamaahId}/ajax', [DepartureController::class, 'updateJenisTransaksiStatusJamaahAjax'])
        ->name('departure.update-jenis-transaksi-status-jamaah-ajax');

    // ---- Status Jamaah Jenis Transaksi (single toggle - form lama) ----
    Route::patch(
        'departure/update-jenis-transaksi-status-jamaah/{departureJenisTransaksiId}/{jamaahId}',
        [DepartureController::class, 'updateJenisTransaksiStatusJamaah']
    )->name('departure.update-jenis-transaksi-status-jamaah');

    // ---- Bulk update status jamaah Jenis Transaksi ----
    Route::post('departure/{departureId}/jenis-transaksi/{departureJenisTransaksiId}/status-jamaah-bulk', [DepartureController::class, 'bulkUpdateJenisTransaksiStatusJamaah'])
        ->name('departure.bulk-update-jenis-transaksi-status-jamaah');

    // ---- Detail Jenis Transaksi ----
    Route::get(
        'get-jenis-transaksi-detail/{departureJenisTransaksiId}',
        [DepartureController::class, 'getJenisTransaksiDetail']
    )->name('get-jenis-transaksi-detail');

    // ==========================================
    // PAKET TOUR HOTEL
    // ==========================================
    Route::put('departure/{id}/paket-tour-hotel', [DepartureController::class, 'updatePaketTourHotel'])
        ->name('departure.update-paket-tour-hotel');
    Route::get('departure/{id}/paket-tour-hotels', [DepartureController::class, 'getPaketTourHotels'])
        ->name('departure.get-paket-tour-hotels');

    // ==========================================
    // CATATAN, STATUS, RECALCULATE
    // ==========================================
    Route::put('departure/{id}/update-catatan', [DepartureController::class, 'updateCatatan'])
        ->name('departure.update-catatan');

    Route::patch('departure/{id}/update-status', [DepartureController::class, 'updateStatus'])
        ->name('departure.update-status');
    Route::post('departure/{id}/recalculate', [DepartureController::class, 'recalculate'])
        ->name('departure.recalculate');
    Route::post('departure/recalculate-all', [DepartureController::class, 'recalculateAll'])
        ->name('departure.recalculate-all');

    Route::post('departure/{id}/sync-all', [DepartureController::class, 'syncAll'])
        ->name('departure.sync-all');
    Route::post('departure/{id}/sync-jamaahs', [DepartureController::class, 'syncJamaahs'])
        ->name('departure.sync-jamaahs');

    Route::post('departure/{id}/mark-selesai', [DepartureController::class, 'markSelesai'])
        ->name('departure.mark-selesai');
    Route::post('departure/{id}/batalkan-selesai', [DepartureController::class, 'batalkanSelesai'])
        ->name('departure.batalkan-selesai');

    // ==========================================
    // AJAX HELPER ROUTES (untuk Departure)
    // ==========================================
    Route::get('get-jamaah-by-produk/{id_produk}', [DepartureController::class, 'getJamaahByProduk'])
        ->name('get-jamaah-by-produk');
    Route::get('get-kamars-by-hotel/{idHotel}', [DepartureController::class, 'getKamarsByHotel'])
        ->name('get-kamars-by-hotel');
    Route::get('get-kamars-by-hotel-with-selected/{idHotel}/{departureId}', [DepartureController::class, 'getKamarsByHotelWithSelected'])
        ->name('get-kamars-by-hotel-with-selected');
    Route::get('get-kamars-by-hotel-for-tour/{idHotel}/{departureId}', [DepartureController::class, 'getKamarsByHotelForTour'])
        ->name('get-kamars-for-tour');
    Route::get('departure/{id}/sync-jamaah-tersedia', [DepartureController::class, 'syncJamaahCandidates'])
        ->name('departure.sync-jamaah-tersedia');

    // ==========================================
    // REKAP KEUANGAN
    // ==========================================
    Route::get('rekap-keuangan', [RekapKeuanganController::class, 'index'])
        ->name('rekap-keuangan.index');

    Route::get('rekap-keuangan/create', [RekapKeuanganController::class, 'create'])
        ->name('rekap-keuangan.create');

    Route::post('rekap-keuangan/pengeluaran', [RekapKeuanganController::class, 'storePengeluaran'])
        ->name('rekap-keuangan.pengeluaran.store');

    Route::get('rekap-keuangan/export-pdf', [RekapKeuanganController::class, 'exportPdf'])
        ->name('rekap-keuangan.export-pdf');

    Route::get('rekap-keuangan/{id}', [RekapKeuanganController::class, 'show'])
        ->name('rekap-keuangan.show')
        ->where('id', '[0-9]+');

    Route::get('rekap-keuangan/{id}/edit', [RekapKeuanganController::class, 'edit'])
        ->name('rekap-keuangan.edit')
        ->where('id', '[0-9]+');

    Route::put('rekap-keuangan/{id}', [RekapKeuanganController::class, 'updatePengeluaran'])
        ->name('rekap-keuangan.pengeluaran.update')
        ->where('id', '[0-9]+');

    Route::delete('rekap-keuangan/{id}', [RekapKeuanganController::class, 'destroyPengeluaran'])
        ->name('rekap-keuangan.pengeluaran.destroy')
        ->where('id', '[0-9]+');

    // ==========================================
    // REKAP PEMBAYARAN (Jamaah & Keluarga)
    // ==========================================
    Route::prefix('rekap-pembayaran')->name('rekap-pembayaran.')->group(function () {
        Route::get('/', [RekapPembayaranController::class, 'index'])
            ->name('index');
        Route::get('/jamaah', [RekapPembayaranController::class, 'jamaah'])
            ->name('jamaah');
        Route::get('/keluarga', [RekapPembayaranController::class, 'keluarga'])
            ->name('keluarga');
        Route::get('/transaksi', [RekapPembayaranController::class, 'transaksi'])
            ->name('transaksi');
        Route::get('/export-csv', [RekapPembayaranController::class, 'exportCsv'])
            ->name('export-csv');
        Route::get('/export-pdf', [RekapPembayaranController::class, 'exportPdf'])
            ->name('export-pdf');
    });
});
