<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * `selisih` (Sisa Fisik - Sisa Buku) & `harga_total` (Sisa Fisik x Harga
 * Satuan) SENGAJA TIDAK disimpan sbg kolom -- dihitung on-the-fly (murni
 * turunan dari `sisa_buku`/`sisa_fisik`/`harga_satuan`, hindari 2 sumber
 * kebenaran), lihat accessor di bawah.
 */
class ItemStokOpnameFisik extends Model
{
    protected $table = 'item_stok_opname_fisik';

    protected $fillable = [
        'stok_opname_fisik_id', 'barang_id', 'sisa_buku', 'sisa_fisik', 'harga_satuan', 'keterangan',
    ];

    public function stokOpnameFisik(): BelongsTo
    {
        return $this->belongsTo(StokOpnameFisik::class, 'stok_opname_fisik_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function getSelisihAttribute(): float
    {
        return (float) $this->sisa_fisik - (float) $this->sisa_buku;
    }

    public function getHargaTotalAttribute(): float
    {
        return (float) $this->sisa_fisik * (float) $this->harga_satuan;
    }
}
