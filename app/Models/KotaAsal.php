<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KotaAsal extends Model
{
    use HasFactory;

    protected $table = 'kota_asals';
    protected $primaryKey = 'id_kota';

    protected $fillable = [
        'nama_kota',
        'provinsi',
        'pulau',
        'bandara_terdekat'
    ];

    public function jamaahs()
    {
        return $this->hasMany(Jamaah::class, 'kota_asal', 'nama_kota');
    }

    /**
     * Harga produk paket yang berangkat dari kota ini
     */
    public function hargaProduk()
    {
        return $this->hasMany(ProdukHargaBulanan::class, 'kota_asal_id', 'id_kota');
    }
}
