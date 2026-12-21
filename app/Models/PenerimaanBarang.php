<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penerimaan Hibah -- jalur barang masuk stok TANPA lewat RKA/Rekanan-
 * pembelian/Order Barang sama sekali (donasi/hibah, tidak ada anggaran,
 * tidak ada guard pagu). Skema dirombak 2026-08-15 dari tabel bootstrap
 * lama (`2026_08_06_100008_create_goods_receipts_table`) yang tadinya
 * dirancang menampung "Belanja" JUGA -- keputusan user: cakupan "Belanja"
 * SUDAH ditangani total oleh tahap 7 Pengadaan (BAP Penyerahan Barang,
 * sudah menambah `stok_opname` dgn Rekanan+RKA+guard yg benar), jadi menu
 * ini dipersempit MURNI Hibah supaya tidak dobel-hitung stok.
 *
 * `rekanan_id` = pemberi hibah, WAJIB dari master `rekanan` (bukan teks
 * bebas) -- dikonfirmasi user, reuse tabel Rekanan yang sudah ada (bukan
 * bikin tabel "Pemberi Hibah" baru).
 *
 * Alur: `status` HANYA `draft` (bisa diedit/tambah-hapus item) vs
 * `terverifikasi` (terkunci total, `stok_opname` sudah bertambah -- lihat
 * `Persediaan\PenerimaanHibah\Index::verifikasi()`). Pengurus Barang input
 * (draft), Pejabat Penatausahaan Barang verifikasi (`boleh_verifikasi` di
 * `level_menu`, pola generik yang sudah ada di app ini -- BUKAN kolom FK
 * peran baru).
 */
class PenerimaanBarang extends Model
{
    protected $table = 'penerimaan_barang';

    protected $fillable = [
        'opd_id', 'unit_kerja_id', 'no_transaksi', 'rekanan_id',
        'no_dokumen', 'tgl_dokumen', 'penerima_id', 'no_bap', 'tgl_bap',
        'total_nilai', 'keterangan', 'path_dokumen', 'hash_dokumen',
        'status', 'diverifikasi_oleh', 'diverifikasi_pada', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tgl_dokumen' => 'date',
            'tgl_bap' => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function rekanan(): BelongsTo
    {
        return $this->belongsTo(Rekanan::class, 'rekanan_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'penerima_id')->withTrashed();
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemPenerimaanBarang::class, 'penerimaan_id');
    }
}
