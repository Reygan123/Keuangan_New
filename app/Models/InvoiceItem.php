<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $table = 'invoice_items';

    protected $fillable = [
        'invoice_id',
        'description',
        'tanggal_item',
        'qty',
        'satuan',
        'harga',
        'total',
    ];

    protected $casts = [
        'tanggal_item' => 'date',
        'qty' => 'float',
        'harga' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Format qty tanpa trailing zero yang tidak perlu (mis. 1.00 -> 1, 1.50 -> 1.5)
     * plus satuan jika tersedia (mis. "1.5 Sesi").
     */
    public function getFormattedQtyAttribute(): string
    {
        $qtyStr = rtrim(rtrim(number_format((float) $this->qty, 2, '.', ''), '0'), '.');

        return $this->satuan ? "{$qtyStr} {$this->satuan}" : $qtyStr;
    }

    // Auto calculate total sebelum save
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $model->total = (float) $model->qty * (float) $model->harga;
        });
    }
}
