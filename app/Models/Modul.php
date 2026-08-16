<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Modul extends Model
{
    use HasFactory;

    protected $table = 'modul';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'ikon',
        'warna',
        'no_urut',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'no_urut'      => 'integer',
        ];
    }

    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class, 'modul_id');
    }
}
