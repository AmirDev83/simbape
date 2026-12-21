<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pegawai extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pegawai';

    protected $fillable = [
        'simpeg_id',
        'opd_id',
        'unit_kerja_id',
        'nip',
        'nama',
        'jenis_kelamin',
        'jabatan',
        'pangkat',
        'golongan',
        'status_aktif',
        'sumber_data',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * Tugas yang MASIH berjalan; selama ada, pegawai tidak boleh dihapus.
     * Riwayat (order, pemakaian, stok opname, RKA tahun lalu) tidak menahan:
     * penghapusan hanya menyembunyikan (soft delete).
     *
     * @return string[]
     */
    public static function tugasAktif(int $id): array
    {
        $db = fn (string $t) => \Illuminate\Support\Facades\DB::table($t);
        $cek = [
            'akun pengguna' => fn () => $db('pengguna')->where('pegawai_id', $id),
            'Data Pejabat' => fn () => $db('data_pejabat')->where(fn ($q) => $q->where('pimpinan_pegawai_id', $id)->orWhere('bendahara_pegawai_id', $id)),
            'Data Pengurus Pekerjaan' => fn () => $db('data_pengurus_pekerjaan')->where('pegawai_id', $id),
            'Panitia Penerima Barang' => fn () => $db('panitia_pph_anggota')->where('pegawai_id', $id),
            'PPTK pada RKA tahun berjalan' => fn () => $db('rencana_anggaran')->where('pptk_id', $id)
                ->where('tahun_anggaran', '>=', DataPengurusPekerjaan::tahunAktif()),
        ];

        return array_keys(array_filter($cek, fn ($q) => $q()->exists()));
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function pengguna(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Pengguna::class, 'pegawai_id');
    }

    /**
     * "Golongan (Pangkat)" -- mis. "Pembina (IV/a)", format konvensi
     * kepegawaian yg lazim. Sumbernya `golongan`/`pangkat` dari apisimak
     * (2026-08-16, lihat memory session "laporan-persediaan-design") --
     * kosong kalau pegawai belum tersinkron/belum dipilih via apisimak.
     */
    public function getPangkatGolonganAttribute(): ?string
    {
        if ($this->golongan && $this->pangkat) {
            return "{$this->golongan} ({$this->pangkat})";
        }

        return $this->golongan ?: $this->pangkat;
    }
}
