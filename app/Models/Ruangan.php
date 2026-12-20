<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ruangan -- master unit internal OPD/UPT (tujuan distribusi barang di
 * modul Operasional). Lihat docblock migrasi `create_ruangan_table` utk
 * alasan penamaan "Ruangan" (bukan "Bidang").
 */
class Ruangan extends Model
{
    protected $table = 'ruangan';

    protected $fillable = [
        'opd_id', 'unit_kerja_id', 'kode', 'nama', 'status_aktif', 'dibuat_oleh',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
    ];

    /**
     * Buat ruangan dgn kode otomatis `{kode opd}.{kode UPT atau 'OPD'}.{4 digit urut}`.
     * Urut dihitung per prefix (banyak UPT berbagi kode yg sama); unique constraint DB
     * jadi wasit akhir kalau tabrakan, lalu dicoba lagi.
     */
    public static function buatDenganKode(array $data, int $percobaan = 0): self
    {
        $kodeOpd = Opd::find($data['opd_id'])?->kode ?? 'OPD';
        $kodeUnit = $data['unit_kerja_id'] ? (UnitKerja::find($data['unit_kerja_id'])?->kode ?? 'UPT') : 'OPD';
        $prefix = "{$kodeOpd}.{$kodeUnit}.";
        $urutan = static::where('kode', 'like', $prefix . '%')->pluck('kode')
            ->map(fn ($kode) => (int) substr($kode, strlen($prefix)))->max() + 1;
        $data['kode'] = $prefix . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);

        try {
            return static::create($data);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'kode') && $percobaan < 5) {
                return static::buatDenganKode($data, $percobaan + 1);
            }
            throw $e;
        }
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }
}
