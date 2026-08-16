<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sumber kebenaran TUNGGAL utk scope data (`tipe_scope`) DAN akses menu
 * (`modul`/`menu` relasi) pengguna -- gantikan kombinasi lama `peran`
 * (cuma scope) + Hak Akses manual per-orang (keputusan user 2026-08-08,
 * ikut pola `D:\PALUTA\SPPD Online`). Lihat migrasi
 * `2026_08_08_190001_create_level_tables.php` utk detail lengkap & alasan.
 */
class Level extends Model
{
    protected $table = 'level';

    protected $fillable = ['nama', 'deskripsi', 'tipe_scope'];

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'level_id');
    }

    public function modul(): BelongsToMany
    {
        return $this->belongsToMany(Modul::class, 'level_modul', 'level_id', 'modul_id')->withTimestamps();
    }

    public function menu(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'level_menu', 'level_id', 'menu_id')
            ->withPivot(['boleh_lihat', 'boleh_tambah', 'boleh_ubah', 'boleh_hapus', 'boleh_ekspor', 'boleh_verifikasi'])
            ->withTimestamps();
    }
}
