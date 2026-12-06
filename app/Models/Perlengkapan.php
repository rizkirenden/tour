<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Perlengkapan extends Model
{
    use HasFactory;

    /**
     * ✅ FIX FINAL: nama tabel sebenarnya adalah 'perlengkapans' (PAKAI 's'),
     * sesuai migration create_perlengkapans_table.
     */
    protected $table = 'perlengkapans';

    protected $primaryKey = 'id_perlengkapan';

    protected $fillable = [
        'nama_perlengkapan',
        'deskripsi',
        'harga_satuan',
        'satuan',
        'kategori',
    ];

    protected $casts = [
        'harga_satuan' => 'integer',
    ];

    // ==========================================
    // RELASI
    // ==========================================

    public function produkPakets()
    {
        return $this->belongsToMany(ProdukPaket::class, 'paket_produk_perlengkapan', 'id_perlengkapan', 'id_produk')
                    ->withPivot('kuantitas', 'catatan')
                    ->withTimestamps();
    }

    public function paketProdukPerlengkapans()
    {
        return $this->hasMany(PaketProdukPerlengkapan::class, 'id_perlengkapan', 'id_perlengkapan');
    }

    /**
     * ✅ Relasi ke departure_perlengkapan.
     * Tabel departure_perlengkapan punya FK 'id_perlengkapan' → refer ke 'perlengkapans.id_perlengkapan'.
     */
    public function departurePerlengkapans()
    {
        return $this->hasMany(DeparturePerlengkapan::class, 'id_perlengkapan', 'id_perlengkapan');
    }

    // ==========================================
    // ACCESSOR
    // ==========================================

    public function getHargaSatuanFormattedAttribute()
    {
        return 'Rp ' . number_format($this->harga_satuan, 0, ',', '.');
    }

    public function getKategoriBadgeAttribute()
    {
        $colors = [
            'Koper'     => 'bg-blue-100 text-blue-700',
            'Pakaian'   => 'bg-green-100 text-green-700',
            'Aksesoris' => 'bg-purple-100 text-purple-700',
            'Dokumen'   => 'bg-yellow-100 text-yellow-700',
            'Lainnya'   => 'bg-gray-100 text-gray-700',
        ];

        return $colors[$this->kategori] ?? 'bg-gray-100 text-gray-700';
    }

    public function getKategoriIconAttribute()
    {
        $icons = [
            'Koper'     => 'fa-suitcase',
            'Pakaian'   => 'fa-tshirt',
            'Aksesoris' => 'fa-gem',
            'Dokumen'   => 'fa-file-alt',
            'Lainnya'   => 'fa-box',
        ];

        return $icons[$this->kategori] ?? 'fa-box';
    }

    public function scopeByKategori($query, $kategori)
    {
        return $query->where('kategori', $kategori);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where('nama_perlengkapan', 'like', "%{$search}%");
    }
}
