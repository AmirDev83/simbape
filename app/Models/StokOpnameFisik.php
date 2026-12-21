<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Berita Acara Stok Opname -- proses hitung fisik gudang, dibanding "Sisa
 * Menurut Buku" (sistem), format identik `docs/STOCK OPNAME.xlsx`. Beda
 * dari `StokOpname` (saldo per bulan, ledger) -- ini adalah SESI
 * pemeriksaan fisik (1 baris = 1 kali opname per OPD/UPT), begitu
 * `selesai()` akan MENYESUAIKAN `StokOpname` via `upsertMutasi()` supaya
 * sistem match kondisi fisik. Lihat memory session
 * "laporan-persediaan-design".
 */
class StokOpnameFisik extends Model
{
    protected $table = 'stok_opname_fisik';

    protected $fillable = [
        'opd_id', 'unit_kerja_id', 'no_transaksi', 'tgl_opname', 'tahun',
        'pengurus_barang_id', 'pangkat_golongan', 'keterangan', 'status',
        'status_persetujuan', 'alasan_penolakan', 'ditolak_oleh', 'ditolak_pada',
        'diselesaikan_oleh', 'diselesaikan_pada', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tgl_opname' => 'date',
            'diselesaikan_pada' => 'datetime',
            'ditolak_pada' => 'datetime',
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

    public function pengurusBarang(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pengurus_barang_id')->withTrashed();
    }

    public function diselesaikanOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diselesaikan_oleh');
    }

    public function ditolakOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'ditolak_oleh');
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemStokOpnameFisik::class, 'stok_opname_fisik_id');
    }
}
