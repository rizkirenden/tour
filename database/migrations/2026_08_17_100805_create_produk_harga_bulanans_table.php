<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_harga_bulanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_paket_id')
                ->constrained('produk_pakets', 'id_produk')
                ->cascadeOnDelete();
            $table->foreignId('keberangkatan_id')
                ->constrained('produk_keberangkatans', 'id')
                ->cascadeOnDelete();
            $table->foreignId('kota_asal_id')
                ->constrained('kota_asals', 'id_kota')
                ->cascadeOnDelete();

            // Bulan & tahun HARGA (boleh beda dengan bulan/tahun keberangkatan)
            $table->unsignedTinyInteger('bulan')->comment('1-12, bulan harga');
            $table->unsignedSmallInteger('tahun')->comment('tahun harga');

            $table->bigInteger('harga')->default(0);
            $table->integer('kuota')->default(0);
            $table->string('flyer')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Dalam 1 keberangkatan, kombinasi kota+bulan+tahun tidak boleh dobel
            $table->unique(
                ['keberangkatan_id', 'kota_asal_id', 'bulan', 'tahun'],
                'harga_keb_kota_bulan_tahun_unique'
            );

            $table->index(['produk_paket_id', 'bulan', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_harga_bulanan');
    }
};
