<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProdukHargaBulanan extends Model
{
    use HasFactory;

    protected $table = 'produk_harga_bulanan';

    protected $fillable = [
        'produk_paket_id',
        'keberangkatan_id',
        'kota_asal_id',
        'bulan',
        'tahun',
        'harga',
        'kuota',
        'flyer',
        'is_active',
    ];

    protected $casts = [
        'bulan'     => 'integer',
        'tahun'     => 'integer',
        'harga'     => 'integer',
        'kuota'     => 'integer',
        'is_active' => 'boolean',
    ];

    public function produkPaket()
    {
        return $this->belongsTo(ProdukPaket::class, 'produk_paket_id', 'id_produk');
    }

    public function keberangkatan()
    {
        return $this->belongsTo(ProdukKeberangkatan::class, 'keberangkatan_id', 'id');
    }

    public function kotaAsal()
    {
        return $this->belongsTo(KotaAsal::class, 'kota_asal_id', 'id_kota');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getBulanFormattedAttribute()
    {
        return Carbon::create(2000, (int) $this->bulan, 1)->translatedFormat('F');
    }

    /**
     * Label periode harga (bulan + tahun)
     */
    public function getPeriodeFormattedAttribute()
    {
        return $this->bulan_formatted . ' ' . $this->tahun;
    }

    public function getHargaFormattedAttribute()
    {
        return 'Rp ' . number_format($this->harga, 0, ',', '.');
    }

    public function getFlyerUrlAttribute()
    {
        return $this->flyer ? asset('storage/' . $this->flyer) : null;
    }

    public function getKuotaBadgeAttribute()
    {
        if (!$this->kuota) {
            return '<span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600">Tidak Terbatas</span>';
        }

        return '<span class="px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">'
            . number_format($this->kuota, 0, ',', '.') . ' Orang</span>';
    }
}
