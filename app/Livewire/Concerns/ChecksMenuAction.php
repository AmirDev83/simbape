<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Penegakan hak akses granular per-aksi (boleh_tambah/ubah/hapus/ekspor/
 * verifikasi) di level method Livewire — FSD §8 backlog (susulan 2026-08-08,
 * ditemukan user: kolom aksi selain "Lihat" di Kelola Level belum
 * ditegakkan di mana pun). `EnsureMenuAccess` middleware cuma menggerbang
 * `boleh_lihat` (buka halaman) — trait ini menggerbang AKSI di dalamnya.
 *
 * Pola pemakaian di tiap komponen (di awal method mutasi, SEBELUM validasi/
 * simpan — guard backend, bukan cuma UI disabled):
 * ```php
 * public function store()
 * {
 *     if ($this->tolakJikaTidakBoleh($this->xxx_id ? 'boleh_ubah' : 'boleh_tambah')) {
 *         return;
 *     }
 *     ...
 * }
 * ```
 *
 * Menu ditentukan dari NAMA ROUTE aktif (sama persis pola `EnsureMenuAccess`
 * — cocokkan ke `menu.nama_rute`), bukan properti hardcode per komponen,
 * supaya tidak ada 2 sumber kebenaran yang bisa basi kalau route berubah.
 *
 * ⚠️ GOTCHA PENTING (ditemukan user 2026-08-08, susulan setelah trait ini
 * "lolos" tes tinker tapi ternyata tidak memblok apa pun di browser nyata):
 * `request()->route()` TIDAK BISA dipanggil langsung di dalam method aksi
 * (`store()`/`delete()`/dst) karena method itu jalan lewat request AJAX ke
 * endpoint internal Livewire (`livewire/update`), BUKAN request asli ke
 * route halaman (`persediaan.data-pejabat.index` dst). Livewire memang
 * mencoba mencocokkan ulang route asli (`PersistentMiddleware::getRouteFromRequest()`),
 * TAPI itu di-`setRouteResolver()` ke objek request KLONING internal
 * (`$request->duplicate()`), bukan ke instance `request()` global yg
 * dipakai kode aplikasi — jadi `request()->route()` di method Livewire
 * tetap salah/null, guard selalu jatuh ke "izinkan" (menu tidak ketemu).
 * Solusi: tangkap nama route SEKALI SAJA saat `mount()` sungguhan (request
 * halaman asli, bukan AJAX) lewat trait-hook otomatis Livewire
 * `mountChecksMenuAction()`, simpan ke properti publik `$izinRouteName`
 * (ikut ke-serialize/dipulihkan otomatis di tiap request AJAX berikutnya
 * krn ini properti Livewire biasa, bukan bergantung ke `request()` lagi).
 */
trait ChecksMenuAction
{
    public $izinRouteName;

    public function mountChecksMenuAction()
    {
        $this->izinRouteName = request()->route()?->getName();
    }

    /**
     * @param  string  $aksi  boleh_tambah|boleh_ubah|boleh_hapus|boleh_ekspor|boleh_verifikasi
     *
     * PUBLIC (bukan protected) -- 2026-08-16, dipakai langsung dari Blade
     * (`@if($this->izinkan('boleh_tambah'))`) utk sembunyikan tombol
     * Tambah/Ubah/Hapus/Ekspor kalau user gak py grant, susulan dari
     * `tolakJikaTidakBoleh()` yg SUDAH lama menggerbang backend-nya --
     * ini cuma polish UI, keamanan tetap di guard backend yg sudah ada.
     */
    public function izinkan(string $aksi): bool
    {
        return $this->izinkanRute($this->izinRouteName ?? request()->route()?->getName(), $aksi);
    }

    /** Sama dgn izinkan(), utk aksi milik menu LAIN (mis. tombol Order di halaman Data RKA). */
    public function izinkanRute(?string $routeName, string $aksi): bool
    {
        $user = auth()->user();

        if (! $user || $user->isSuperAdmin()) {
            return true;
        }

        if (! $routeName) {
            return true;
        }

        $menu = DB::table('menu')->where('nama_rute', $routeName)->first();
        if (! $menu) {
            // Route belum terdaftar sbg menu -- konsisten dgn EnsureMenuAccess,
            // biarkan lewat (bukan tanggung jawab guard ini).
            return true;
        }

        $izin = DB::table('level_menu')
            ->where('level_id', $user->level_id)
            ->where('menu_id', $menu->id)
            ->first();

        return (bool) ($izin->{$aksi} ?? false);
    }

    /**
     * Return true kalau DITOLAK (dan sudah flash pesan error) -- panggil
     * di awal method, `if ($this->tolakJikaTidakBoleh('boleh_hapus')) return;`
     */
    protected function tolakJikaTidakBoleh(string $aksi, ?string $pesan = null): bool
    {
        if ($this->izinkan($aksi)) {
            return false;
        }

        session()->flash('error', $pesan ?? 'Anda tidak memiliki izin untuk aksi ini.');

        return true;
    }
}
