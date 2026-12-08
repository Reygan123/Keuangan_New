<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_audiensis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usaha_id')->constrained('usahas')->cascadeOnDelete();
            $table->string('layout_mode')->default('standard');
            $table->string('nomor_surat')->unique();
            $table->date('tanggal_surat');
            $table->string('tempat_surat')->default('Cimahi');
            $table->string('lampiran')->nullable();
            $table->string('perihal');
            $table->string('kepada_jabatan');
            $table->string('kepada_tempat')->default('Di Tempat');
            $table->string('salam_pembuka')->default('Dengan hormat,');
            $table->text('paragraf_pembuka')->nullable();
            $table->text('paragraf_program')->nullable();
            $table->string('judul_agenda')->default('Agenda Audiensi yang Diusulkan:');
            $table->json('agenda_items')->nullable();
            $table->text('kalimat_kesediaan')->nullable();
            $table->text('kontak_pic')->nullable();
            $table->text('kalimat_lampiran')->nullable();
            $table->text('paragraf_penutup')->nullable();
            $table->string('salam_penutup')->default('Hormat kami,');
            $table->string('nama_perusahaan_ttd')->default('PT Hexagon Karyatama Indonesia / Jatidiri.app');
            $table->string('nama_penandatangan')->default('Maulis Taufik Kosasih, S.Pd.');
            $table->string('jabatan_penandatangan')->default('Direktur PT Hexagon Karyatama Indonesia / CEO Jatidiri.app');
            $table->boolean('use_ttd_image')->default(true);
            $table->text('prompt_ai')->nullable();
            $table->json('custom_sections')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_audiensis');
    }
};
