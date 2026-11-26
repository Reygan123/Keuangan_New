<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Faktur extends Model
{
    use HasFactory;

    protected $fillable = [
        'usaha_id',
        'transaksi_id',
        'nomor_faktur',
        'tanggal_faktur',
        'kepada_nama',
        'kepada_lokasi',
        'ppn_type',
        'ppn_value',
        'tempat_ttd',
        'tanggal_ttd',
        'nama_perusahaan_ttd',
        'nama_penandatangan',
        'jabatan_penandatangan',
        'use_ttd_image',
        'catatan',
    ];

    protected $casts = [
        'tanggal_faktur' => 'date',
        'tanggal_ttd' => 'date',
        'ppn_value' => 'float',
        'use_ttd_image' => 'boolean',
    ];

    public function usaha()
    {
        return $this->belongsTo(Usaha::class);
    }

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function items()
    {
        return $this->hasMany(FakturItem::class);
    }

    public static function defaults(): array
    {
        return [
            'kepada_lokasi' => 'di Jakarta',
            'ppn_type' => 'percent',
            'ppn_value' => 11,
            'tempat_ttd' => 'Jakarta',
            'nama_perusahaan_ttd' => 'PT. HEXAGON KARYATAMA INDONESIA',
            'nama_penandatangan' => 'Maulis Taufik Kosasih',
            'jabatan_penandatangan' => 'Direktur',
            'use_ttd_image' => true,
        ];
    }

    public function getSubTotalAttribute(): float
    {
        return (float) $this->items->sum('jumlah_harga');
    }

    public function getTotalPpnAttribute(): float
    {
        $subTotal = $this->sub_total;
        $val = (float) ($this->ppn_value ?? 0);

        if ($val <= 0) {
            return 0.0;
        }

        if ($this->ppn_type === 'percent') {
            return round($subTotal * ($val / 100), 2);
        }

        return $val;
    }

    public function getGrandTotalAttribute(): float
    {
        return $this->sub_total + $this->total_ppn;
    }

    public function getTerbilangTextAttribute(): string
    {
        $nilai = (int) round($this->grand_total);
        if ($nilai <= 0) {
            return 'Nol rupiah.';
        }

        return ucfirst(strtolower(trim(Kuitansi::terbilang($nilai))) . ' rupiah.');
    }
}
