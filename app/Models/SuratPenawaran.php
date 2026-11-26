<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class SuratPenawaran extends Model
{
    public const TIPE_HEXA = 'hexa';
    public const TIPE_JATIDIRI = 'jatidiri';

    public const MODE_STANDARD = 'standard';
    public const MODE_FLEXIBLE = 'flexible';

    public const TIPE_LABELS = [
        self::TIPE_HEXA => 'Hexagon (PT Hexagon Karyatama Indonesia)',
        self::TIPE_JATIDIRI => 'Jatidiri (Jatidiri.app)',
    ];

    protected $fillable = [
        'usaha_id',
        'tipe_surat',
        'layout_mode',
        'nomor_surat',
        'tanggal_surat',
        'tempat_surat',
        'lampiran',
        'judul_penawaran',
        'perihal',
        'kepada_nama',
        'disusun_oleh',
        'highlight_jumlah',
        'highlight_produk',
        'highlight_harga_satuan',
        'caption_produk',
        'salam_pembuka',
        'paragraf_pembuka',
        'penyedia_nama',
        'penyedia_alamat',
        'penyedia_npwp',
        'penyedia_nib',
        'penyedia_jabatan_pimpinan',
        'penyedia_nama_pimpinan',
        'label_nilai_penawaran',
        'ppn_note',
        'pengantar_ketentuan',
        'ketentuan_harga_layanan',
        'ketentuan_administrasi',
        'ringkasan_kartu',
        'paragraf_penutup',
        'use_ttd_image',
        'prompt_ai',
        'custom_sections',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'ketentuan_harga_layanan' => 'array',
        'ketentuan_administrasi' => 'array',
        'ringkasan_kartu' => 'array',
        'custom_sections' => 'array',
        'use_ttd_image' => 'boolean',
    ];

    public function usaha()
    {
        return $this->belongsTo(Usaha::class);
    }

    public function items()
    {
        return $this->hasMany(SuratPenawaranItem::class)->orderBy('id');
    }

    public static function defaultsHexa(): array
    {
        return [
            'tipe_surat' => self::TIPE_HEXA,
            'tempat_surat' => 'Bandung',
            'lampiran' => '1 (Satu) Berkas',
            'disusun_oleh' => 'PT Hexagon Karyatama Indonesia',
            'salam_pembuka' => 'Dengan hormat,',
            'penyedia_nama' => 'PT Hexagon Karyatama Indonesia',
            'penyedia_alamat' => 'Jl. Abdul Halim No. 128, Cimahi Tengah, Kota Cimahi 40522',
            'penyedia_npwp' => '65.715.439.9-429.000',
            'penyedia_nib' => '0906220006395',
            'penyedia_jabatan_pimpinan' => 'Chief Executive Officer',
            'penyedia_nama_pimpinan' => 'Maulis Taufik K. Purwadinata',
            'label_nilai_penawaran' => 'NILAI PENAWARAN (SEBELUM PPN)',
            'ppn_note' => '*Catatan: Harga belum termasuk Pajak',
            'pengantar_ketentuan' => 'Berikut syarat dan ketentuan yang berlaku untuk Surat Penawaran Harga ini.',
            'ketentuan_harga_layanan' => [
                ['title' => 'Pajak', 'text' => 'Seluruh harga belum termasuk PPN 11%.'],
                ['title' => 'Scope of Work', 'text' => 'Ruang lingkup pekerjaan terlampir dan menjadi bagian dari penawaran ini.'],
                ['title' => 'SLA', 'text' => 'SLA infrastruktur yang diberikan sebesar 99,8%.'],
                ['title' => 'Tanggung jawab', 'text' => 'Hexagon tidak bertanggung jawab atas data maupun aplikasi pelanggan yang berpotensi melanggar hukum dan peraturan perundang-undangan di Indonesia.'],
            ],
            'ketentuan_administrasi' => [
                ['text' => 'Invoice dikirim dalam bentuk softcopy melalui email.'],
                ['text' => 'Invoice hardcopy: tambahan Jakarta Rp10.000,- dan luar Jakarta Rp15.000,- (belum termasuk PPN 11%).'],
                ['text' => 'Biaya yang telah dibayarkan tidak dapat dikembalikan (non-refundable) apabila proyek dibatalkan.'],
                ['text' => 'Dokumen wajib: Purchase Order (PO), KTP atau paspor, dan NPWP.'],
            ],
            'ringkasan_kartu' => [
                ['label' => 'Harga', 'value' => 'Belum termasuk PPN 11%'],
                ['label' => 'Dokumen', 'value' => 'PO, KTP/Paspor, NPWP'],
                ['label' => 'Invoice', 'value' => 'Softcopy via email'],
                ['label' => 'SLA', 'value' => 'Infrastruktur 99,8%'],
            ],
            'use_ttd_image' => true,
        ];
    }

    public static function defaultsJatidiri(): array
    {
        return [
            'tipe_surat' => self::TIPE_JATIDIRI,
            'tempat_surat' => 'Cimahi',
            'lampiran' => '1 (Satu) Berkas Proposal Kerja Sama',
            'disusun_oleh' => 'Jatidiri.app',
            'salam_pembuka' => "Assalamu'alaikum warahmatullahi wabarakatuh.\nDengan hormat,",
            'penyedia_nama' => 'PT Hexagon Karyatama Indonesia (Jatidiri.app)',
            'penyedia_alamat' => 'Jl. Abdul Halim No. 128, Cimahi Tengah, Kota Cimahi 40522',
            'penyedia_npwp' => '65.715.439.9-429.000',
            'penyedia_nib' => '0906220006395',
            'penyedia_jabatan_pimpinan' => 'CEO Jatidiri',
            'penyedia_nama_pimpinan' => 'Maulis Taufik Purwadinata, S.Pd.',
            'label_nilai_penawaran' => 'ESTIMASI NILAI INVESTASI PROGRAM',
            'ppn_note' => '*Catatan: Nilai & mekanisme final disesuaikan pada rapat kebutuhan dan RAB.',
            'pengantar_ketentuan' => 'Berikut ruang lingkup layanan dan mekanisme pelaksanaan Program Jatidiri:',
            'ketentuan_harga_layanan' => [
                ['title' => 'Asesmen Psikologi', 'text' => 'Tes Kecerdasan, Bakat Akademik, Kepribadian, Gaya Belajar, Minat Karier, Kepribadian Kerja, dan Kesehatan Mental.'],
                ['title' => 'Layanan Khusus & Pendukung', 'text' => 'Jatidiri Kesiapan Kerja Luar Negeri, Executive Dashboard, BK Digital, HalloPsy, Leadership Program, dan Peer Counselor Training.'],
                ['title' => 'Moda Pelaksanaan', 'text' => 'Dapat dilaksanakan secara luring, daring, maupun hybrid sesuai kesiapan sarana dan jadwal instansi mitra.'],
                ['title' => 'Kerahasiaan Data', 'text' => 'Data pribadi peserta didik dijaga ketat sesuai prinsip etik profesi HIMPSI dan peraturan perundang-undangan yang berlaku.'],
            ],
            'ketentuan_administrasi' => [
                ['text' => 'Rapat pemetaan kebutuhan untuk menetapkan sasaran, jumlah peserta, modul layanan, jadwal, dan PIC.'],
                ['text' => 'Instansi mitra menyiapkan data peserta, ruang/perangkat, koneksi internet, serta persetujuan peserta/orang tua bila diperlukan.'],
                ['text' => 'Hasil disampaikan melalui Executive Dashboard serta sesi debrief bersama pimpinan dan tim BK/PIC.'],
                ['text' => 'Narahubung: Jatidiri.app | WhatsApp: 0812-2218-1823 | Email: jatidiriapps@gmail.com.'],
            ],
            'ringkasan_kartu' => [
                ['label' => 'Platform', 'value' => 'Asesmen & BK Digital'],
                ['label' => 'Moda', 'value' => 'Luring / Daring / Hybrid'],
                ['label' => 'Pelaporan', 'value' => 'Laporan & Executive Dashboard'],
                ['label' => 'Masa Berlaku', 'value' => '30 hari sejak tanggal surat'],
            ],
            'use_ttd_image' => true,
        ];
    }

    public static function defaultsFor(?string $tipeSurat): array
    {
        return $tipeSurat === self::TIPE_JATIDIRI
            ? self::defaultsJatidiri()
            : self::defaultsHexa();
    }

    public function getTotalPenawaranAttribute(): float
    {
        if ($this->relationLoaded('items')) {
            return (float) $this->items->sum(fn ($item) => (float) $item->qty * (float) $item->harga_satuan);
        }

        return (float) $this->items()->sum('jumlah_harga');
    }

    public function getTerbilangTextAttribute(): string
    {
        $nilai = (int) round($this->total_penawaran);
        if ($nilai <= 0) {
            return 'NOL RUPIAH.';
        }

        return strtoupper(trim(Kuitansi::terbilang($nilai))) . ' RUPIAH.';
    }

    public function getTempatTanggalSuratAttribute(): string
    {
        $defaultTempat = $this->tipe_surat === self::TIPE_JATIDIRI ? 'Cimahi' : 'Bandung';
        $tempat = trim((string) ($this->tempat_surat ?: $defaultTempat));
        $tanggal = $this->tanggal_surat
            ? Carbon::parse($this->tanggal_surat)->locale('id')->translatedFormat('d F Y')
            : Carbon::now()->locale('id')->translatedFormat('d F Y');

        return "{$tempat}, {$tanggal}";
    }
}
