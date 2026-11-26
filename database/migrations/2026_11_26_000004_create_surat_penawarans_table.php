<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_penawarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->onDelete('cascade');
            $table->string('tipe_surat', 30)->default('hexa');

            $table->string('nomor_surat')->unique();
            $table->date('tanggal_surat')->nullable();
            $table->string('tempat_surat')->default('Bandung');
            $table->string('lampiran')->default('1 (Satu) Berkas');

            $table->string('judul_penawaran')->nullable();
            $table->string('perihal');
            $table->string('kepada_nama');
            $table->string('disusun_oleh')->default('PT Hexagon Karyatama Indonesia');

            // Cover highlight cards
            $table->string('highlight_jumlah')->nullable();
            $table->string('highlight_produk')->nullable();
            $table->string('highlight_harga_satuan')->nullable();
            $table->string('caption_produk')->nullable();

            // Section 1: Pendahuluan & Identitas
            $table->string('salam_pembuka')->default('Dengan hormat,');
            $table->text('paragraf_pembuka')->nullable();
            $table->string('penyedia_nama')->default('PT Hexagon Karyatama Indonesia');
            $table->text('penyedia_alamat')->nullable();
            $table->string('penyedia_npwp')->nullable();
            $table->string('penyedia_nib')->nullable();
            $table->string('penyedia_jabatan_pimpinan')->default('Chief Executive Officer');
            $table->string('penyedia_nama_pimpinan')->default('Maulis Taufik K. Purwadinata');

            // Section 2: Rincian Penawaran
            $table->string('label_nilai_penawaran')->default('NILAI PENAWARAN (SEBELUM PPN)');
            $table->string('ppn_note')->default('*Catatan: Harga belum termasuk Pajak');

            // Section 3: Syarat & Ketentuan + Ringkasan
            $table->string('pengantar_ketentuan')->nullable();
            $table->json('ketentuan_harga_layanan')->nullable();
            $table->json('ketentuan_administrasi')->nullable();
            $table->json('ringkasan_kartu')->nullable();

            // Section 4: Penutup & Pengesahan
            $table->text('paragraf_penutup')->nullable();
            $table->boolean('use_ttd_image')->default(true);

            // Brief prompt used to generate with AI
            $table->text('prompt_ai')->nullable();

            $table->timestamps();
        });

        Schema::create('surat_penawaran_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_penawaran_id')->constrained('surat_penawarans')->onDelete('cascade');
            $table->string('nama_item');
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->decimal('qty', 10, 2)->default(1);
            $table->string('satuan', 50)->default('Unit');
            $table->decimal('jumlah_harga', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_penawaran_items');
        Schema::dropIfExists('surat_penawarans');
    }
};
