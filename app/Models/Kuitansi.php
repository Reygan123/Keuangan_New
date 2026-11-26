<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kuitansi extends Model
{
    use HasFactory;

    public const TIPE_HEXA = 'hexa';
    public const TIPE_JATIDIRI = 'jatidiri';

    public const TIPE_LABELS = [
        self::TIPE_HEXA => 'Kwitansi Hexa',
        self::TIPE_JATIDIRI => 'Kwitansi Jatidiri',
    ];

    protected $fillable = [
        'transaksi_id',
        'usaha_id',
        'tipe_kuitansi',
        'dari_nama',
        'no_rekening',
        'dari_alamat',
        'nomor_kuitansi',
        'tanggal_pembayaran',
        'telah_terima_dari',
        'metode_pembayaran',
        'jumlah_dibayar',
        'untuk_pembayaran',
        'tanda_tangan_penerima',
        'label_penandatangan',
        'jabatan_penandatangan',
    ];

    protected $casts = [
        'tanggal_pembayaran' => 'date',
        'jumlah_dibayar' => 'float',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function usaha()
    {
        return $this->belongsTo(Usaha::class);
    }

    public static function defaultTypeForUsaha(?Usaha $usaha): string
    {
        if ($usaha && stripos($usaha->nama, 'jatidiri') !== false) {
            return self::TIPE_JATIDIRI;
        }

        return self::TIPE_HEXA;
    }

    public static function defaultsForType(string $tipe): array
    {
        $isJatidiri = $tipe === self::TIPE_JATIDIRI;

        return [
            'dari_nama' => 'Hexagon Karyatama Indonesia',
            'no_rekening' => $isJatidiri ? '1320529111818' : '1300021882983',
            'dari_alamat' => 'Jl. Abdul Halim No.128, Cimahi Tengah, Kota Cimahi 40522',
            'label_penandatangan' => $isJatidiri ? 'Penerima' : 'PT. Hexagon Karyatama Indonesia',
            'tanda_tangan_penerima' => $isJatidiri ? 'Irma Ropiah' : 'Maulis Taufik kosasih',
            'jabatan_penandatangan' => $isJatidiri ? 'Finance' : '',
        ];
    }

    public function getResolvedTipeAttribute(): string
    {
        if (!empty($this->tipe_kuitansi) && array_key_exists($this->tipe_kuitansi, self::TIPE_LABELS)) {
            return $this->tipe_kuitansi;
        }

        return self::defaultTypeForUsaha($this->usaha);
    }

    public function getTipeLabelAttribute(): string
    {
        return self::TIPE_LABELS[$this->resolved_tipe] ?? 'Kwitansi Hexa';
    }

    public function getSenderNameAttribute(): string
    {
        return $this->dari_nama ?: 'Hexagon Karyatama Indonesia';
    }

    public function getSenderRekeningAttribute(): string
    {
        if (!empty($this->no_rekening)) {
            return $this->no_rekening;
        }

        return $this->resolved_tipe === self::TIPE_JATIDIRI ? '1320529111818' : '1300021882983';
    }

    public function getSenderAddressAttribute(): string
    {
        return $this->dari_alamat ?: 'Jl. Abdul Halim No.128, Cimahi Tengah, Kota Cimahi 40522';
    }

    public function getPayerDisplayNameAttribute(): string
    {
        if (!empty($this->telah_terima_dari)) {
            return $this->telah_terima_dari;
        }

        if ($this->transaksi) {
            return $this->transaksi->pelanggan?->nama
                ?? $this->transaksi->supplier?->nama
                ?? '-';
        }

        return '-';
    }

    public function getPaymentPurposeAttribute(): string
    {
        if (!empty($this->untuk_pembayaran)) {
            return $this->untuk_pembayaran;
        }

        return $this->transaksi?->keterangan ?? '-';
    }

    public function getTerbilangTextAttribute(): string
    {
        $nilai = (int) round((float) ($this->jumlah_dibayar ?? 0));
        if ($nilai <= 0) {
            return 'Nol Rupiah';
        }

        return trim(self::terbilang($nilai)) . ' Rupiah';
    }

    public static function terbilang(int $angka): string
    {
        $angka = abs($angka);
        $baca = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($angka < 12) {
            return $baca[$angka];
        }
        if ($angka < 20) {
            return trim(self::terbilang($angka - 10) . ' Belas');
        }
        if ($angka < 100) {
            return trim(self::terbilang(intdiv($angka, 10)) . ' Puluh ' . self::terbilang($angka % 10));
        }
        if ($angka < 200) {
            return trim('Seratus ' . self::terbilang($angka - 100));
        }
        if ($angka < 1000) {
            return trim(self::terbilang(intdiv($angka, 100)) . ' Ratus ' . self::terbilang($angka % 100));
        }
        if ($angka < 2000) {
            return trim('Seribu ' . self::terbilang($angka - 1000));
        }
        if ($angka < 1000000) {
            return trim(self::terbilang(intdiv($angka, 1000)) . ' Ribu ' . self::terbilang($angka % 1000));
        }
        if ($angka < 1000000000) {
            return trim(self::terbilang(intdiv($angka, 1000000)) . ' Juta ' . self::terbilang($angka % 1000000));
        }
        if ($angka < 1000000000000) {
            return trim(self::terbilang(intdiv($angka, 1000000000)) . ' Miliar ' . self::terbilang($angka % 1000000000));
        }

        return trim(self::terbilang(intdiv($angka, 1000000000000)) . ' Triliun ' . self::terbilang($angka % 1000000000000));
    }
}
