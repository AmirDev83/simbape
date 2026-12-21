<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Header RKA (Rencana Kebutuhan Anggaran) -- format SIPD (2026-08-09):
 * 1 baris = 1 kombinasi Sub Kegiatan + Kode Rekening + Sumber Dana per
 * tahun/OPD/UPT.
 *
 * `pagu_anggaran` -- angka RESMI dari DPA/SIPD, diisi MANUAL di form,
 * batas atas. `total_rincian` -- hasil SUM otomatis `rencana_anggaran_detail`
 * (BUKAN diketik manual, dulu namanya "nilai_pagu" sebelum dipisah dari
 * `pagu_anggaran` -- lihat migrasi `2026_08_09_160001`), TIDAK BOLEH
 * melebihi `pagu_anggaran`. `no_rka` -- kode sistem auto-generate UNIQUE
 * per RKA (`{tahun}.{kode opd}.{4 digit urut}`), BEDA dari `no_dokumen`
 * (tetap manual+opsional, itu nomor SK/dokumen resmi).
 *
 * `pptk_id` FK ke `pegawai` (bukan `pengguna`) -- nilainya ditarik dari
 * `data_pengurus_pekerjaan` dgn `jabatan='ppk'`. Nama kolom TETAP "pptk_id"
 * walau jabatan sumbernya bernama "PPK" -- dikonfirmasi user 2026-08-09
 * keduanya peran yg SAMA (lihat catatan rename PPTK->PPK di FSD §9 v3.14),
 * kolom SENGAJA tidak ikut di-rename biar gak ada migrasi rename berisiko
 * cuma demi konsistensi penamaan (lihat migrasi `2026_08_09_150002`).
 *
 * `status` (`VARCHAR`, BUKAN `ENUM`) -- RKA HANYA tau "draft" (bisa
 * diedit/tambah-hapus detail) vs "bukan draft" (terkunci). Tahap lanjutan
 * (`proses`/`serah terima`/`selesai` dst) itu MILIK & DIUBAH OLEH modul
 * Pengadaan nanti (belum dibangun) -- RKA SENGAJA TIDAK PUNYA tombol ubah
 * status manual sama sekali (dikonfirmasi user 2026-08-09: "RKA di buat
 * belum tentu di proses", transisi status cuma efek samping dari aksi di
 * Pengadaan). Migrasi `2026_08_09_160001`.
 */
class RencanaAnggaran extends Model
{
    use \App\Models\Concerns\SesuaiPptk;

    protected $table = 'rencana_anggaran';

    /** Status anggaran (bukan tahap administrasi Order). */
    const STATUS_LABEL = [
        'draft' => 'Belum dipesan',
        'diproses' => 'Dipesan sebagian',
        'selesai' => 'Habis dipesan',
    ];

    protected $fillable = [
        'no_dokumen', 'no_rka', 'tahun_anggaran', 'opd_id', 'unit_kerja_id',
        'sub_kegiatan_id', 'kode_anggaran_id', 'sumber_dana_id',
        'pagu_anggaran', 'total_rincian', 'nilai_pagu_revisi',
        'rincian_bulanan', 'path_dokumen', 'nama_dokumen', 'hash_dokumen', 'pptk_id',
        'status', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return ['rincian_bulanan' => 'array'];
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatanAnggaran::class, 'sub_kegiatan_id');
    }

    public function kodeAnggaran(): BelongsTo
    {
        return $this->belongsTo(KodeAnggaran::class, 'kode_anggaran_id');
    }

    public function sumberDana(): BelongsTo
    {
        return $this->belongsTo(SumberDana::class, 'sumber_dana_id');
    }

    public function pptk(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pptk_id')->withTrashed();
    }

    public function detail(): HasMany
    {
        return $this->hasMany(RencanaAnggaranDetail::class, 'rencana_anggaran_id');
    }

    /**
     * Semua Order Barang (Pengadaan) yang pernah dibuat dari RKA ini --
     * many-to-one, 1 RKA bisa punya banyak Order selama sisa pagu masih
     * ada (lihat docblock `PesananBarang`). Dipakai utk menghitung status
     * RKA (`draft` vs terkunci) dari akumulasi Order AKTIF (status !=
     * `dibatalkan`), bukan disimpan sbg flag terpisah.
     */
    public function pesananBarang(): HasMany
    {
        return $this->hasMany(PesananBarang::class, 'rencana_anggaran_id');
    }
}
