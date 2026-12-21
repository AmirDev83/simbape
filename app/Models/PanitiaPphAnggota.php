<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Anggota Panitia (PPHP / Panitia Penerima Barang -- 1 konsep yg sama,
 * lihat doc-comment `PanitiaPph`). `pegawai_id` WAJIB (FK, bukan lagi
 * nullable+fallback nama/NIP mentah -- kolom itu sudah dihapus 2026-08-09,
 * konsisten dgn prinsip "rujuk pegawai via FK" yg dipakai di seluruh app).
 */
class PanitiaPphAnggota extends Model
{
    protected $table = 'panitia_pph_anggota';

    protected $fillable = ['panitia_pph_id', 'pegawai_id', 'jabatan_panitia', 'no_urut'];

    public function panitia(): BelongsTo
    {
        return $this->belongsTo(PanitiaPph::class, 'panitia_pph_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id')->withTrashed();
    }
}
