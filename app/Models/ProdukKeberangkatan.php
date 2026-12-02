<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProdukKeberangkatan extends Model
{
    use HasFactory;

    protected $table = 'produk_keberangkatans';

    protected $fillable = [
        'produk_paket_id',
        'bulan',
        'tahun',
        'is_active',
    ];

    protected $casts = [
        'bulan'     => 'integer',
        'tahun'     => 'integer',
        'is_active' => 'boolean',
    ];

    public function produkPaket()
    {
        return $this->belongsTo(ProdukPaket::class, 'produk_paket_id', 'id_produk');
    }

    public function hargas()
    {
        return $this->hasMany(ProdukHargaBulanan::class, 'keberangkatan_id', 'id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getBulanFormattedAttribute()
    {
        return Carbon::create(2000, (int) $this->bulan, 1)->translatedFormat('F');
    }

    public function getKeberangkatanFormattedAttribute()
    {
        return $this->bulan_formatted . ' ' . $this->tahun;
    }

    public function getKeberangkatanBadgeAttribute()
    {
        return '<span class="px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-700">'
            . e($this->keberangkatan_formatted) . '</span>';
    }
}
