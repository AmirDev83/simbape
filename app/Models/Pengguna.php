<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * ⚠️ Perombakan besar 2026-08-08: `peran` (string) + `is_super_admin`
 * (boolean terpisah) + Hak Akses manual per-orang SEMUA DIHAPUS, diganti
 * `level_id` (FK ke `Level`) sbg SATU sumber kebenaran utk scope data DAN
 * akses menu sekaligus (keputusan user, ikut pola `D:\PALUTA\SPPD
 * Online`). Baca `Level` model + migrasi `2026_08_08_190001` utk detail.
 */
class Pengguna extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $fillable = [
        'pegawai_id',
        'level_id',
        'username',
        'email',
        'password',
        'status_aktif',
        'wajib_ganti_kredensial',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'status_aktif'      => 'boolean',
            'wajib_ganti_kredensial' => 'boolean',
        ];
    }

    // ─── Relasi ──────────────────────────────────────────────────────────

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id')->withTrashed();
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class, 'level_id');
    }

    // ─── Helper level/scope ─────────────────────────────────────────────

    /** Level PPTK: hanya melihat Data RKA yang ditugaskan kepadanya. */
    public function isPptk(): bool
    {
        return $this->level?->nama === 'PPTK';
    }

    public function isSuperAdmin(): bool
    {
        return $this->level?->tipe_scope === 'bypass_total';
    }

    /**
     * "Admin" (tipe_scope=bypass_scope): bypass SCOPE data (lihat semua
     * OPD/UPT, spt Super Admin), TAPI menu TETAP ketat sesuai grant
     * `level_menu` miliknya sendiri -- TIDAK ikut bypass menu spt Super
     * Admin. Lihat `getIzinMenu()`/`punyaAksesMod()` di bawah.
     */
    public function isAdmin(): bool
    {
        return $this->level?->tipe_scope === 'bypass_scope';
    }

    /**
     * Cakupan data OPD murni (FSD §1.3a) — null kalau tipe_scope
     * bypass_total/bypass_scope (lihat semua), ATAU kalau user ini
     * UPT-scoped (pakai `unitKerjaScopeId()` sebagai gantinya, BUKAN
     * opd_id sbg fallback — itu justru pelanggaran isolasi ATURAN KERAS).
     * Selain itu (level `tipe_scope=scoped` TANPA `unit_kerja_id`) →
     * `pegawai->opd_id`.
     *
     * ⚠️ JANGAN dipakai sendirian di query manapun yang OPD/UPT-scoped —
     * SELALU pasangkan dgn `unitKerjaScopeId()` (lihat pola di
     * `applyScope()`/`applyScopeToUnitKerjaTable()` di bawah).
     */
    public function opdScopeId(): ?int
    {
        if ($this->isSuperAdmin() || $this->isAdmin() || $this->unitKerjaScopeId()) {
            return null;
        }

        return $this->pegawai?->opd_id;
    }

    /**
     * Cakupan data UPT (FSD §1.3a, model final) — null kalau
     * bypass_total/bypass_scope ATAU user ini OPD-scoped murni. Kalau
     * terisi, user WAJIB dibatasi cuma ke UPT ini saja (isolasi TOTAL dari
     * OPD induk & UPT sebelah).
     *
     * Sengaja TIDAK ada kolom `pegawai.is_upt` terpisah — `unit_kerja_id`
     * nullable di `pegawai` sudah cukup tidak ambigu (§8 backlog #17).
     */
    public function unitKerjaScopeId(): ?int
    {
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return null;
        }

        return $this->pegawai?->unit_kerja_id;
    }

    /**
     * Terapkan filter isolasi OPD/UPT (FSD §1.3a) ke query builder MANAPUN
     * — POLA BAKU wajib dipakai di SEMUA modul OPD/UPT-scoped, jangan
     * reimplementasi manual. $opdColumn/$unitKerjaColumn = nama kolom di
     * tabel yg di-query (boleh diawali alias tabel).
     */
    public function applyScope($query, string $opdColumn = 'opd_id', string $unitKerjaColumn = 'unit_kerja_id')
    {
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return $query;
        }

        $unitKerjaId = $this->unitKerjaScopeId();

        if ($unitKerjaId) {
            return $query->where($unitKerjaColumn, $unitKerjaId);
        }

        return $query->where($opdColumn, $this->pegawai?->opd_id)->whereNull($unitKerjaColumn);
    }

    /**
     * Varian `applyScope()` khusus utk query ke tabel `unit_kerja` ITU
     * SENDIRI — lihat penjelasan lengkap di versi sebelumnya (masih
     * berlaku sama).
     */
    public function applyScopeToUnitKerjaTable($query, string $opdColumn = 'opd_id', string $idColumn = 'id')
    {
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return $query;
        }

        $unitKerjaId = $this->unitKerjaScopeId();

        if ($unitKerjaId) {
            return $query->where($idColumn, $unitKerjaId);
        }

        return $query->where($opdColumn, $this->pegawai?->opd_id);
    }

    // ─── Helper akses menu/modul (dari Level, bukan per-orang lagi) ─────

    /**
     * Super Admin bypass total. Selain itu (termasuk Admin!) WAJIB ada
     * baris di `level_modul` milik level-nya -- Admin TIDAK bypass menu
     * walau bypass scope data (lihat catatan `isAdmin()`).
     */
    public function punyaAksesMod(string $kodeModul): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->level()
            ->whereHas('modul', fn ($q) => $q->where('kode', $kodeModul)->where('status_aktif', true))
            ->exists();
    }

    /**
     * Sama pola dgn `punyaAksesMod()` -- baca grant dari `level_menu`
     * milik level pengguna, BUKAN tabel per-orang lagi (`akses_menu_pengguna`
     * dihapus dari alur, lihat migrasi 2026_08_08_190001).
     */
    public function getIzinMenu(string $kodeMenu): ?object
    {
        if ($this->isSuperAdmin()) {
            return (object) [
                'boleh_lihat'      => true,
                'boleh_tambah'     => true,
                'boleh_ubah'       => true,
                'boleh_hapus'      => true,
                'boleh_ekspor'     => true,
                'boleh_verifikasi' => true,
            ];
        }

        $menu = $this->level?->menu()->where('kode', $kodeMenu)->first();

        if (! $menu) {
            return null;
        }

        return (object) [
            'boleh_lihat'      => (bool) $menu->pivot->boleh_lihat,
            'boleh_tambah'     => (bool) $menu->pivot->boleh_tambah,
            'boleh_ubah'       => (bool) $menu->pivot->boleh_ubah,
            'boleh_hapus'      => (bool) $menu->pivot->boleh_hapus,
            'boleh_ekspor'     => (bool) $menu->pivot->boleh_ekspor,
            'boleh_verifikasi' => (bool) $menu->pivot->boleh_verifikasi,
        ];
    }
}
