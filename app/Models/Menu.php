<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $table = 'menu';

    /**
     * ⚠️ Diperbaiki 2026-08-08 -- sebelumnya field di sini
     * (`parent_id`/`url`/`urutan`) TIDAK COCOK sama sekali dgn kolom
     * fisik tabel (`induk_id`/`nama_rute`/`no_urut`). Model ini gak
     * pernah dipakai (semua komponen Livewire query lewat `DB::table()`
     * langsung), jadi celah ini gak pernah ketahuan sampai dipakai di
     * `Level::menu()`.
     */
    protected $fillable = [
        'modul_id',
        'induk_id',
        'kode',
        'nama',
        'nama_rute',
        'ikon',
        'no_urut',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function modul()
    {
        return $this->belongsTo(Modul::class, 'modul_id');
    }

    public function induk()
    {
        return $this->belongsTo(Menu::class, 'induk_id');
    }

    public function anak()
    {
        return $this->hasMany(Menu::class, 'induk_id')->orderBy('no_urut');
    }
}
