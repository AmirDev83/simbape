<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemPemakaianBarang extends Model
{
    protected $table = 'item_pemakaian_barang';

    protected $fillable = [
        'pemakaian_id', 'barang_id', 'kuantitas', 'harga_satuan', 'subtotal',
    ];

    public function pemakaian(): BelongsTo
    {
        return $this->belongsTo(PemakaianBarang::class, 'pemakaian_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
