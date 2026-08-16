<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Detail barang per Order Barang -- barang WAJIB dipilih dari
 * `rencana_anggaran_detail` milik RKA yang direferensikan `pesanan_barang`
 * induknya (checklist), BUKAN input bebas / bukan pilih langsung dari
 * master `barang`. Baris ini IMMUTABLE begitu `pesanan_barang.status`
 * lewat dari `dipesan` (lock granular per tahap) -- sekaligus berfungsi
 * sbg riwayat/ledger pemesanan per barang RKA (tidak perlu tabel riwayat
 * terpisah, cukup query baris ini).
 *
 * `harga_satuan` = harga ORDER (default disalin dari
 * `rencanaAnggaranDetail.harga_satuan` saat baris dibuat, TAPI operator
 * bisa mengubahnya -- harga riil rekanan saat pesan bisa beda dari harga
 * acuan RKA). Harga RKA tetap bisa dibandingkan lewat relasi
 * `rencanaAnggaranDetail`, TIDAK disalin ulang ke kolom lain di sini.
 *
 * `barang_id` SENGAJA disimpan redundan (bisa juga ditarik lewat
 * `rencanaAnggaranDetail.barang_id`) -- supaya laporan "1 barang -> kemana
 * saja order-nya" lintas RKA/OPD/tahun bisa query langsung
 * `WHERE barang_id = X` tanpa join berat ke rencana_anggaran_detail dulu.
 */
class ItemPesananBarang extends Model
{
    protected $table = 'item_pesanan_barang';

    protected $fillable = [
        'pesanan_barang_id', 'rencana_anggaran_detail_id', 'barang_id',
        'kuantitas', 'harga_satuan', 'subtotal',
    ];

    public function pesananBarang(): BelongsTo
    {
        return $this->belongsTo(PesananBarang::class, 'pesanan_barang_id');
    }

    public function rencanaAnggaranDetail(): BelongsTo
    {
        return $this->belongsTo(RencanaAnggaranDetail::class, 'rencana_anggaran_detail_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
}
