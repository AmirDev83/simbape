<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu kop per OPD (unit_kerja_id NULL) atau per UPT. UPT tidak mewarisi kop OPD. */
class KopSurat extends Model
{
    protected $table = 'kop_surat';

    protected $fillable = ['opd_id', 'unit_kerja_id', 'nama_file', 'path_word', 'path_gambar', 'lebar_mm'];

    public static function untuk(int $opdId, ?int $unitKerjaId): ?self
    {
        return static::where('opd_id', $opdId)->where('unit_kerja_id', $unitKerjaId)->first();
    }
}
