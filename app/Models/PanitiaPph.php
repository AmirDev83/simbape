<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Panitia Pemeriksa Hasil Pekerjaan -- DIKONFIRMASI user 2026-08-09 sama
 * persis dgn "Panitia Penerima Barang" utk BAP serah terima (istilah resmi
 * PPHP di Perpres 16/2018 memang mencakup pemeriksaan barang, bukan cuma
 * pekerjaan/jasa) -- TIDAK dibuat tabel baru, dipakai ulang. 1 baris per
 * OPD/UPT (header, py `no_sk`+`tgl_sk` sendiri, TERPISAH dari SK Data
 * Pejabat), anggotanya (`anggota()`) Ketua/Sekretaris/Anggota WAJIB rujuk
 * `pegawai` via FK (kolom teks `nip`/`nama` lama sudah dihapus).
 *
 * ⚠️ BEDA dari `DataPengurusPekerjaan` -- itu penugasan 1 ORANG per
 * JABATAN (Pengguna Anggaran/Kuasa PA/dst, gak py SK, gak py struktur
 * kelompok). Panitia ini struktur KELOMPOK (Ketua+N Anggota) dgn SK
 * sendiri -- 2 konsep beda, jangan dicampur/disamakan.
 */
class PanitiaPph extends Model
{
    protected $table = 'panitia_pph';

    protected $fillable = ['opd_id', 'unit_kerja_id', 'no_sk', 'tgl_sk', 'status_aktif'];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'tgl_sk' => 'date',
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

    public function anggota(): HasMany
    {
        return $this->hasMany(PanitiaPphAnggota::class, 'panitia_pph_id')->orderBy('no_urut');
    }
}
