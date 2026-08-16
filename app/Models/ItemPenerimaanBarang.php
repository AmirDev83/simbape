<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Detail barang per Penerimaan Hibah -- barang dipilih BEBAS dari master
 * `barang` (BEDA dari `ItemPesananBarang` yang wajib dari
 * `rencana_anggaran_detail` RKA) -- karena Hibah tidak terikat anggaran/
 * RKA sama sekali. `nama_barang`/`satuan` denormalisasi lama SUDAH
 * DIHAPUS (migrasi 2026-08-15) -- dibaca via relasi `barang()`.
 */
class ItemPenerimaanBarang extends Model
{
    protected $table = 'item_penerimaan_barang';

    protected $fillable = [
        'penerimaan_id', 'barang_id', 'kuantitas', 'harga_satuan', 'subtotal',
    ];

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(PenerimaanBarang::class, 'penerimaan_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
