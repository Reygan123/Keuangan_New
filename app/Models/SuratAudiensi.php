<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class SuratAudiensi extends Model
{
    public const MODE_STANDARD = 'standard';
    public const MODE_FLEXIBLE = 'flexible';

    protected $fillable = [
        'usaha_id',
        'layout_mode',
        'nomor_surat',
        'tanggal_surat',
        'tempat_surat',
        'lampiran',
        'perihal',
        'kepada_jabatan',
        'kepada_tempat',
        'salam_pembuka',
        'paragraf_pembuka',
        'paragraf_program',
        'judul_agenda',
        'agenda_items',
        'kalimat_kesediaan',
        'kontak_pic',
        'kalimat_lampiran',
        'paragraf_penutup',
        'salam_penutup',
        'nama_perusahaan_ttd',
        'nama_penandatangan',
        'jabatan_penandatangan',
        'use_ttd_image',
        'prompt_ai',
        'custom_sections',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'agenda_items' => 'array',
        'custom_sections' => 'array',
        'use_ttd_image' => 'boolean',
    ];

    public function usaha()
    {
        return $this->belongsTo(Usaha::class);
    }

    public static function defaultsJatidiri(): array
    {
        return [
            'tempat_surat' => 'Cimahi',
            'lampiran' => '1 (satu) berkas',
            'perihal' => 'Permohonan Audiensi Program Jatidiri Sekolah',
            'kepada_tempat' => 'Di Tempat',
            'salam_pembuka' => 'Dengan hormat,',
            'judul_agenda' => 'Agenda Audiensi yang Diusulkan:',
            'agenda_items' => [
                'Pemaparan konsep, tujuan, tahapan, dan manfaat Program Jatidiri Sekolah bagi peserta didik dan institusi mitra.',
                'Pemetaan kebutuhan dan prioritas pengembangan karakter peserta didik sesuai jenjang dan karakteristik unit.',
                'Penjajakan program percontohan yang mencakup asesmen awal, umpan balik, psikoedukasi, pendampingan, serta evaluasi hasil.',
                'Pembahasan dukungan Jatidiri lainnya meliputi asesmen potensi dan minat-bakat, kesehatan mental, konseling, parenting, serta peningkatan kapasitas pendidik.',
            ],
            'kalimat_kesediaan' => 'Pelaksanaan Audiensi menyesuaikan dengan kesediaan waktu dari perwakilan instansi mitra.',
            'kontak_pic' => 'Untuk informasi lebih lanjut dapat menghubungi nomor PIC : +62 851-4239-8721 (admin) atau tim Marketing Jatidiri +62 822-6218-7654 (Fahru).',
            'kalimat_lampiran' => 'Sebagai bahan awal, bersama surat ini kami lampirkan Company Profile Jatidiri.app.',
            'salam_penutup' => 'Hormat kami,',
            'nama_perusahaan_ttd' => 'PT Hexagon Karyatama Indonesia / Jatidiri.app',
            'nama_penandatangan' => 'Maulis Taufik Kosasih, S.Pd.',
            'jabatan_penandatangan' => 'Direktur PT Hexagon Karyatama Indonesia / CEO Jatidiri.app',
            'use_ttd_image' => true,
        ];
    }

    public function getTempatTanggalSuratAttribute(): string
    {
        $tempat = trim((string) ($this->tempat_surat ?: 'Cimahi'));
        $tanggal = $this->tanggal_surat
            ? Carbon::parse($this->tanggal_surat)->locale('id')->translatedFormat('d F Y')
            : Carbon::now()->locale('id')->translatedFormat('d F Y');

        return "{$tempat}, {$tanggal}";
    }
}
