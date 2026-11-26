<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuratPenawaranItem extends Model
{
    protected $fillable = [
        'surat_penawaran_id',
        'nama_item',
        'harga_satuan',
        'qty',
        'satuan',
        'jumlah_harga',
    ];

    protected $casts = [
        'harga_satuan' => 'decimal:2',
        'qty' => 'decimal:2',
        'jumlah_harga' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $item) {
            $item->jumlah_harga = round((float) $item->qty * (float) $item->harga_satuan, 2);
        });
    }

    public function suratPenawaran()
    {
        return $this->belongsTo(SuratPenawaran::class);
    }

    public function getFormattedQtyAttribute(): string
    {
        $qty = (float) $this->qty;
        return $qty == (int) $qty
            ? (string) (int) $qty
            : rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
    }
}
