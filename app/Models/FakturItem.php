<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FakturItem extends Model
{
    use HasFactory;

    protected $table = 'faktur_items';

    protected $fillable = [
        'faktur_id',
        'nama_barang',
        'rincian',
        'qty',
        'satuan',
        'harga_satuan',
        'jumlah_harga',
    ];

    protected $casts = [
        'qty' => 'float',
        'harga_satuan' => 'float',
        'jumlah_harga' => 'float',
    ];

    public function faktur()
    {
        return $this->belongsTo(Faktur::class);
    }

    public function getFormattedQtyAttribute(): string
    {
        $qtyStr = rtrim(rtrim(number_format((float) $this->qty, 2, '.', ''), '0'), '.');

        return $this->satuan ? "{$qtyStr} {$this->satuan}" : $qtyStr;
    }

    /**
     * Pecah rincian per baris; jika belum diawali huruf/angka list (mis. "a. "), otomatis beri "a. ", "b. ", dst.
     */
    public function getRincianLinesAttribute(): array
    {
        if (empty($this->rincian)) {
            return [];
        }

        $rawLines = preg_split('/\r\n|\r|\n/', trim($this->rincian));
        $result = [];
        $letterIndex = 0;

        foreach ($rawLines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            if (preg_match('/^([a-zA-Z0-9]+[\.\)])\s+(.*)$/', $trimmed, $m)) {
                $result[] = ['prefix' => $m[1], 'text' => $m[2]];
            } else {
                $prefix = chr(97 + ($letterIndex % 26)) . '.';
                $result[] = ['prefix' => $prefix, 'text' => $trimmed];
            }
            $letterIndex++;
        }

        return $result;
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $model->jumlah_harga = (float) $model->qty * (float) $model->harga_satuan;
        });
    }
}
