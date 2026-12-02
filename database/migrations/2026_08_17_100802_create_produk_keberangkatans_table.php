<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_keberangkatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_paket_id')
                ->constrained('produk_pakets', 'id_produk')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('bulan')->comment('1-12');
            $table->unsignedSmallInteger('tahun');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['produk_paket_id', 'bulan', 'tahun'], 'keb_produk_bulan_tahun_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_keberangkatans');
    }
};
