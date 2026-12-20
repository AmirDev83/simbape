<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataPengurusPekerjaan extends Model
{
    protected $table = 'data_pengurus_pekerjaan';

    const JABATAN = [
        'pengguna_anggaran' => 'Pengguna Anggaran',
        'kuasa_pengguna_anggaran' => 'Kuasa Pengguna Anggaran',
        'pejabat_penatausahaan_barang' => 'Pejabat Penatausahaan Barang',
        'pengurus_barang' => 'Pengurus Barang',
        'ppk' => 'Pejabat Pembuat Komitmen (PPK)',
    ];

    /**
     * Jabatan yg picker pegawainya dicari LINTAS OPD (bukan cuma OPD yg
     * sedang dibuka) -- dikonfirmasi user 2026-08-08: 1 orang PPK bisa
     * menjabat di banyak OPD sekaligus (mis. 1 PPK menangani 5 OPD). 4
     * jabatan lain TETAP terbatas ke pegawai OPD/UPT sendiri.
     */
    const JABATAN_LINTAS_OPD = ['ppk'];

    /** PPK yg berlaku utk OPD (unitKerjaId null) atau UPT tertentu -- syarat membuat Order Barang. */
    public static function ppk($opdId, $unitKerjaId): ?self
    {
        return static::with('pegawai')->where('opd_id', $opdId)->where('unit_kerja_id', $unitKerjaId)->where('jabatan', 'ppk')->first();
    }

    protected $fillable = [
        'opd_id', 'unit_kerja_id', 'jabatan', 'pegawai_id', 'dibuat_oleh',
    ];

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }
}
