<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Invoice extends Model
{
    use HasFactory;

    public const TIPE_HEXA = 'hexa';
    public const TIPE_JATIDIRI_1 = 'jatidiri_1';
    public const TIPE_JATIDIRI_2 = 'jatidiri_2';

    public const TIPE_LABELS = [
        self::TIPE_HEXA => 'Invoice Hexa',
        self::TIPE_JATIDIRI_1 => 'Invoice Jatidiri - Tipe 1',
        self::TIPE_JATIDIRI_2 => 'Invoice Jatidiri - Tipe 2',
    ];

    protected $fillable = [
        'transaksi_id',
        'usaha_id',
        'tipe_invoice',
        'dari_nama',
        'dari_alamat',
        'nomor_invoice',
        'tanggal_invoice',
        'tanggal_jatuh_tempo',
        'jumlah_pajak',
        'diskon_type',
        'diskon_value',
        'include_tax_note',
        'catatan_pajak',
        'nama_penandatangan',
        'terms_pembayaran',
        'status_invoice',
        'to_client_name',
        'nama_bank',
        'nomor_rekening',
        'atas_nama_rekening',
        'npwp',
    ];

    protected $casts = [
        'tanggal_invoice' => 'date',
        'tanggal_jatuh_tempo' => 'date',
        'jumlah_pajak' => 'float',
        'diskon_value' => 'float',
        'include_tax_note' => 'boolean',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function usaha()
    {
        return $this->belongsTo(Usaha::class);
    }

    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Nilai default per tipe invoice sesuai contoh layout resmi.
     */
    public static function defaultsForType(string $tipe, ?Usaha $usaha = null): array
    {
        $isJatidiri = in_array($tipe, [self::TIPE_JATIDIRI_1, self::TIPE_JATIDIRI_2], true);

        return [
            'dari_nama' => 'Hexagon Karyatama Indonesia',
            'dari_alamat' => "Jl. Abdul Halim No.128,\nCimahi Tengah, Kota Cimahi 40522",
            'nama_bank' => $isJatidiri ? 'Bank Mandiri' : 'Mandiri',
            'nomor_rekening' => $isJatidiri ? '1320529111818' : '1300021882983',
            'atas_nama_rekening' => 'PT. Hexagon Karyatama Indonesia',
            'npwp' => $tipe === self::TIPE_JATIDIRI_2 ? '65.715.439.9-429.000' : '',
            'catatan_pajak' => $tipe === self::TIPE_JATIDIRI_2 ? '*Total Sudah Termasuk Pajak' : '',
            'nama_penandatangan' => $tipe === self::TIPE_JATIDIRI_2 ? 'Irma Ropiah' : '',
        ];
    }

    /**
     * Deteksi tipe default berdasarkan usaha.
     */
    public static function defaultTypeForUsaha(?Usaha $usaha): string
    {
        if ($usaha && stripos($usaha->nama, 'jatidiri') !== false) {
            return self::TIPE_JATIDIRI_1;
        }

        return self::TIPE_HEXA;
    }

    public function getResolvedTipeAttribute(): string
    {
        if (!empty($this->tipe_invoice) && array_key_exists($this->tipe_invoice, self::TIPE_LABELS)) {
            return $this->tipe_invoice;
        }

        return self::defaultTypeForUsaha($this->usaha);
    }

    public function getTipeLabelAttribute(): string
    {
        return self::TIPE_LABELS[$this->resolved_tipe] ?? 'Invoice Hexa';
    }

    public function getClientDisplayNameAttribute(): string
    {
        if ($this->transaksi) {
            return $this->transaksi->pelanggan?->nama
                ?? $this->transaksi->supplier?->nama
                ?? $this->to_client_name
                ?? 'Tanpa Relasi';
        }

        return $this->to_client_name ?: '-';
    }

    public function getSenderNameAttribute(): string
    {
        return $this->dari_nama
            ?: 'Hexagon Karyatama Indonesia';
    }

    public function getSenderAddressAttribute(): string
    {
        return $this->dari_alamat
            ?: "Jl. Abdul Halim No.128,\nCimahi Tengah, Kota Cimahi 40522";
    }

    /**
     * Normalisasi baris item baik dari invoiceItems manual maupun dari relasi transaksi.
     */
    public function getLineItemsAttribute(): Collection
    {
        if ($this->invoiceItems->count() > 0) {
            return $this->invoiceItems->map(function (InvoiceItem $item) {
                return (object) [
                    'description' => $item->description,
                    'tanggal_item' => $item->tanggal_item,
                    'qty' => (float) $item->qty,
                    'satuan' => $item->satuan,
                    'qty_display' => $item->formatted_qty,
                    'harga' => (float) $item->harga,
                    'total' => (float) $item->total,
                ];
            });
        }

        if ($this->transaksi) {
            if ($this->transaksi->detailProduks->count() > 0) {
                return $this->transaksi->detailProduks->map(function ($detail) {
                    $qty = (float) ($detail->kuantitas ?? 1);
                    $harga = (float) ($detail->harga_satuan ?? 0);
                    $qtyStr = rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');

                    return (object) [
                        'description' => $detail->product?->nama ?? ($this->transaksi->keterangan ?? 'Produk'),
                        'tanggal_item' => $this->transaksi->tanggal ? \Carbon\Carbon::parse($this->transaksi->tanggal) : null,
                        'qty' => $qty,
                        'satuan' => $detail->product?->satuan_unit,
                        'qty_display' => $detail->product?->satuan_unit ? "{$qtyStr} {$detail->product->satuan_unit}" : $qtyStr,
                        'harga' => $harga,
                        'total' => $qty * $harga,
                    ];
                });
            }

            $jumlah = (float) ($this->transaksi->jumlah ?? 0);
            return collect([
                (object) [
                    'description' => $this->transaksi->keterangan ?: 'Transaksi',
                    'tanggal_item' => $this->transaksi->tanggal ? \Carbon\Carbon::parse($this->transaksi->tanggal) : null,
                    'qty' => 1.0,
                    'satuan' => null,
                    'qty_display' => '1',
                    'harga' => $jumlah,
                    'total' => $jumlah,
                ],
            ]);
        }

        return collect();
    }

    public function getTotalAttribute()
    {
        return $this->invoiceItems->sum('total');
    }

    public function getSubtotalAttribute()
    {
        return $this->invoiceItems->sum(function ($item) {
            return (float) $item->qty * (float) $item->harga;
        });
    }

    public function getComputedSubtotalAttribute(): float
    {
        if ($this->transaksi && $this->invoiceItems->isEmpty()) {
            return (float) ($this->transaksi->jumlah ?? 0);
        }

        return (float) $this->invoiceItems->sum('total');
    }

    public function getDiscountAmountAttribute(): float
    {
        $subtotal = $this->computed_subtotal;
        $value = (float) ($this->diskon_value ?? 0);

        if ($value <= 0) {
            return 0.0;
        }

        if ($this->diskon_type === 'percent') {
            return round($subtotal * ($value / 100), 2);
        }

        return min($subtotal, $value);
    }

    public function getGrandTotalAttribute(): float
    {
        $afterDiscount = max(0, $this->computed_subtotal - $this->discount_amount);

        return $afterDiscount + (float) ($this->jumlah_pajak ?? 0);
    }
}
