<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Detail RKA per barang -- lihat catatan lengkap di `RencanaAnggaran`.
 * `harga_satuan` di sini SENGAJA disalin dari `barang.harga` saat baris
 * ini dibuat (bukan dibaca live), supaya RKA lama gak ikut berubah kalau
 * harga barang direvisi belakangan.
 *
 * ⚠️ Sebelumnya rujuk ke tabel `standar_harga` (SSH) terpisah -- digabung
 * ke `barang` 2026-08-09 krn sumber data SSH resmi (import vs API) masih
 * belum diputuskan & tabelnya masih kosong/tanpa UI, drpd RKA nunggu tanpa
 * kepastian. Kalau nanti SSH resmi per tahun anggaran jadi kebutuhan
 * konkret (misal laporan SK Bupati), bisa dipisah lagi -- lihat FSD §9.
 */
class RencanaAnggaranDetail extends Model
{
    protected $table = 'rencana_anggaran_detail';

    protected $fillable = [
        'rencana_anggaran_id', 'barang_id', 'kuantitas', 'kuantitas_dipesan', 'harga_satuan', 'subtotal',
    ];

    public function rencanaAnggaran(): BelongsTo
    {
        return $this->belongsTo(RencanaAnggaran::class, 'rencana_anggaran_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Semua baris Order Barang (Pengadaan) yang pernah memesan barang di
     * baris RKA ini -- SEKALIGUS berfungsi sbg riwayat/ledger pemesanan
     * per barang (tidak perlu tabel riwayat terpisah, lihat docblock
     * `ItemPesananBarang`).
     */
    public function itemPesananBarang(): HasMany
    {
        return $this->hasMany(ItemPesananBarang::class, 'rencana_anggaran_detail_id');
    }

    /**
     * Sisa kuantitas yang belum "dijatah" ke Order Barang aktif manapun --
     * SENGAJA accessor (dihitung dari `kuantitas - kuantitas_dipesan`),
     * BUKAN kolom fisik terpisah, supaya tidak ada 2 sumber kebenaran yang
     * bisa drift. `kuantitas_dipesan` sendiri kolom cache yang dihitung
     * ulang otomatis (SUM item_pesanan_barang aktif) tiap kali Order
     * ditambah/dibatalkan -- lihat `Persediaan\Pengadaan\Index`.
     */
    protected function sisaKuantitas(): Attribute
    {
        return Attribute::get(fn () => $this->kuantitas - $this->kuantitas_dipesan);
    }
}
