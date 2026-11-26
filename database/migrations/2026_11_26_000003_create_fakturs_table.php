<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fakturs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->onDelete('cascade');
            $table->foreignId('transaksi_id')->nullable()->constrained('transaksis')->onDelete('set null');
            $table->string('nomor_faktur')->unique();
            $table->date('tanggal_faktur')->nullable();
            $table->string('kepada_nama');
            $table->string('kepada_lokasi')->nullable();
            $table->string('ppn_type', 20)->default('percent');
            $table->decimal('ppn_value', 15, 2)->default(11);
            $table->string('tempat_ttd')->nullable();
            $table->date('tanggal_ttd')->nullable();
            $table->string('nama_perusahaan_ttd')->nullable();
            $table->string('nama_penandatangan')->nullable();
            $table->string('jabatan_penandatangan')->nullable();
            $table->boolean('use_ttd_image')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('faktur_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faktur_id')->constrained('fakturs')->onDelete('cascade');
            $table->text('nama_barang');
            $table->text('rincian')->nullable();
            $table->decimal('qty', 10, 2)->default(1);
            $table->string('satuan', 50)->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('jumlah_harga', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faktur_items');
        Schema::dropIfExists('fakturs');
    }
};
