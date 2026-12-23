<?php

namespace App\Livewire\Administrator\Level;

use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;

/**
 * CRUD Level — SATU sumber kebenaran utk scope data DAN akses menu
 * pengguna (perombakan 2026-08-08, gantikan "Hak Akses" per-orang manual
 * + "Template Akses" preset-sekali-klik yg lama; ikut pola
 * `D:\PALUTA\SPPD Online`). UI matrix checkbox identik pola HakAkses lama,
 * ditambah field `tipe_scope`.
 *
 * 🔄 SUSULAN 2026-08-08: `nama`/`deskripsi`/`tipe_scope` TIDAK BISA DIEDIT
 * lewat form lagi (dikonfirmasi user) — cuma 3 level inti yg ada & gak
 * bisa ditambah/dihapus, identitasnya dianggap tetap. `store()` cuma
 * nyimpen grant modul/menu, kolom identitas level TIDAK disentuh sama
 * sekali. Kolom "Deskripsi" di list diganti ringkasan modul yg di-grant
 * (bukan teks statis lagi).
 */
class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    const LEVEL_INTI = ['Super Admin', 'Admin', 'Operator', 'PPTK'];

    const AKSI_LIST = ['boleh_lihat', 'boleh_tambah', 'boleh_ubah', 'boleh_hapus', 'boleh_ekspor', 'boleh_verifikasi'];

    public $search = '';
    public $isModalOpen = false;

    public $level_id;
    public $nama;
    public $deskripsi;
    public $tipe_scope = 'scoped';

    public $modulAkses = [];
    public $menuAkses = [];
    public $availableModuls = [];
    public $availableMenus = [];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $levels = DB::table('level')
            ->where('nama', 'like', '%' . $this->search . '%')
            ->orderBy('nama')
            ->paginate($this->perPage);

        $modulPerLevel = DB::table('level_modul')
            ->join('modul', 'level_modul.modul_id', '=', 'modul.id')
            ->whereIn('level_modul.level_id', $levels->pluck('id'))
            ->orderBy('modul.no_urut')
            ->select('level_modul.level_id', 'modul.nama')
            ->get()
            ->groupBy('level_id');

        return view('livewire.administrator.level.index', [
            'levels' => $levels,
            'modulPerLevel' => $modulPerLevel,
        ])->layout('layouts.app');
    }

    /**
     * Bikin level baru DIMATIKAN (keputusan user 2026-08-08) -- cuma 3
     * level inti (Super Admin/Admin/Operator) yang boleh ada, tombol
     * "Tambah Level" disembunyikan di UI, guard ini jaga-jaga kalau
     * method dipanggil manual (mis. lewat devtools/wire:click manipulasi).
     */
    public function create()
    {
        session()->flash('error', 'Membuat Level baru dimatikan -- cuma 3 level inti (Super Admin/Admin/Operator) yang tersedia.');
    }

    public function edit($id)
    {
        $level = DB::table('level')->find($id);
        if (! $level) {
            return;
        }

        // Level "Super Admin"/"Admin" cuma boleh diubah Super Admin --
        // ngedit grant menu level "Admin" (yg TIDAK bypass menu, cuma
        // bypass scope) adalah jalur privilege-escalation kalau dibiarkan
        // non-super-admin ubah bebas.
        if (in_array($level->nama, ['Super Admin', 'Admin'], true) && ! auth()->user()->isSuperAdmin()) {
            session()->flash('error', 'Cuma Super Admin yang bisa mengubah level ini.');
            return;
        }

        $this->level_id = $level->id;
        $this->nama = $level->nama;
        $this->deskripsi = $level->deskripsi;
        $this->tipe_scope = $level->tipe_scope;
        $this->loadMatrixData();
        $this->isModalOpen = true;
    }

    private function loadMatrixData(): void
    {
        $this->availableModuls = DB::table('modul')->where('status_aktif', true)->orderBy('no_urut')->get()->toArray();

        // ⚠️ Diperbaiki 2026-08-09: SEBELUMNYA `->orderBy('induk_id')` doang --
        // itu cuma ngurutin numerik nilai induk_id (NULL dulu, lalu id kecil
        // ke besar), BUKAN nge-nest anak tepat di bawah induknya masing2.
        // Akibatnya SEMUA menu top-level (induk_id null) numpuk di atas
        // dulu, baru SEMUA anak grup A, baru SEMUA anak grup B -- jadi anak
        // grup B (mis. Data Pejabat/Data Pengurus Pekerjaan, induk
        // "Konfigurasi") kelihatan numpuk visual PERSIS di bawah anak grup A
        // (Jenis Barang/Master Barang, induk "Master Barang") padahal
        // induknya beda (ditemukan user dari screenshot Kelola Level).
        // Fix: ambil flat list terurut no_urut dulu, baru susun manual jadi
        // [induk, lalu SEMUA anaknya langsung, baru induk berikutnya, dst]
        // -- baru match visual sungguhan yg ada di sidebar.
        $flatMenus = DB::table('menu')->where('status_aktif', true)->orderBy('modul_id')->orderBy('no_urut')->get();

        $menus = collect();
        foreach ($flatMenus->whereNull('induk_id') as $indukMenu) {
            $menus->push($indukMenu);
            foreach ($flatMenus->where('induk_id', $indukMenu->id) as $anakMenu) {
                $menus->push($anakMenu);
            }
        }

        $this->availableMenus = [];
        foreach ($menus as $menu) {
            $this->availableMenus[$menu->modul_id][] = $menu;
        }

        $this->modulAkses = [];
        $this->menuAkses = [];

        $existingModul = $this->level_id
            ? DB::table('level_modul')->where('level_id', $this->level_id)->pluck('modul_id')->toArray()
            : [];

        foreach ($this->availableModuls as $modul) {
            $this->modulAkses[$modul->id] = in_array($modul->id, $existingModul);
        }

        $existingMenu = $this->level_id
            ? DB::table('level_menu')->where('level_id', $this->level_id)->get()->keyBy('menu_id')
            : collect();

        foreach ($menus as $menu) {
            $e = $existingMenu[$menu->id] ?? null;
            $this->menuAkses[$menu->id] = [
                'boleh_lihat' => $e ? (bool) $e->boleh_lihat : false,
                'boleh_tambah' => $e ? (bool) $e->boleh_tambah : false,
                'boleh_ubah' => $e ? (bool) $e->boleh_ubah : false,
                'boleh_hapus' => $e ? (bool) $e->boleh_hapus : false,
                'boleh_ekspor' => $e ? (bool) $e->boleh_ekspor : false,
                'boleh_verifikasi' => $e ? (bool) $e->boleh_verifikasi : false,
            ];
        }
    }

    /**
     * "Pilih semua" per KOLOM aksi utk 1 modul sekaligus (dikonfirmasi
     * user 2026-08-08 -- checkbox satu-satu di matrix banyak menu itu
     * melelahkan). Toggle: kalau semua baris menu di modul itu sudah
     * tercentang utk aksi ini, matikan semua; kalau belum, nyalakan semua.
     */
    public function toggleSemuaKolom($modulId, $aksi)
    {
        if (! in_array($aksi, self::AKSI_LIST, true)) {
            return;
        }

        $menuIds = collect($this->availableMenus[$modulId] ?? [])->pluck('id');
        if ($menuIds->isEmpty()) {
            return;
        }

        $semuaTercentang = $menuIds->every(fn ($id) => $this->menuAkses[$id][$aksi] ?? false);
        $nilaiBaru = ! $semuaTercentang;

        foreach ($menuIds as $id) {
            $this->menuAkses[$id][$aksi] = $nilaiBaru;
        }
    }

    public function store()
    {
        // Membuat Level baru dimatikan (lihat catatan di create()) --
        // store() cuma boleh proses UPDATE ke level yang sudah ada.
        if (! $this->level_id) {
            session()->flash('error', 'Membuat Level baru dimatikan -- cuma 3 level inti (Super Admin/Admin/Operator) yang tersedia.');
            $this->closeModal();
            return;
        }

        $namaLevelAsli = DB::table('level')->where('id', $this->level_id)->value('nama');
        if (in_array($namaLevelAsli, ['Super Admin', 'Admin'], true) && ! auth()->user()->isSuperAdmin()) {
            session()->flash('error', 'Cuma Super Admin yang bisa mengubah level ini.');
            $this->closeModal();
            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            $this->closeModal();
            return;
        }

        // `nama`/`deskripsi`/`tipe_scope` TIDAK ADA di form lagi (dikonfirmasi
        // user 2026-08-08 -- identitas 3 level inti dianggap tetap), jadi
        // store() cuma menyimpan grant modul/menu, kolom identitas level
        // sama sekali tidak disentuh.
        DB::beginTransaction();
        try {
            $levelId = $this->level_id;
            DB::table('level')->where('id', $levelId)->update(['updated_at' => now()]);

            DB::table('level_modul')->where('level_id', $levelId)->delete();
            $modulRows = [];
            foreach ($this->modulAkses as $modulId => $checked) {
                if ($checked) {
                    $modulRows[] = ['level_id' => $levelId, 'modul_id' => $modulId, 'created_at' => now(), 'updated_at' => now()];
                }
            }
            if ($modulRows) {
                DB::table('level_modul')->insert($modulRows);
            }

            // Peta menu_id -> modul_id, dari data matrix yang sama yang
            // dipakai render form (loadMatrixData() dipanggil di create()/
            // edit(), state-nya tetap ada sampai store() lewat snapshot
            // Livewire).
            $modulIdByMenuId = [];
            foreach ($this->availableMenus as $modulId => $menus) {
                foreach ($menus as $menu) {
                    $modulIdByMenuId[$menu->id] = $modulId;
                }
            }

            DB::table('level_menu')->where('level_id', $levelId)->delete();
            $menuRows = [];
            foreach ($this->menuAkses as $menuId => $akses) {
                // Guard backend (bukan cuma UI disabled): grant menu TIDAK
                // disimpan kalau modul induknya sendiri tidak diaktifkan lewat
                // toggle "Akses Modul" -- ditemukan user 2026-08-08, checkbox
                // menu sebelumnya tetap bisa dicentang meski modulnya off.
                $modulIdMenuIni = $modulIdByMenuId[$menuId] ?? null;
                if (! $modulIdMenuIni || empty($this->modulAkses[$modulIdMenuIni])) {
                    continue;
                }

                if ($akses['boleh_lihat'] || $akses['boleh_tambah'] || $akses['boleh_ubah'] || $akses['boleh_hapus'] || $akses['boleh_ekspor'] || $akses['boleh_verifikasi']) {
                    $menuRows[] = array_merge(['level_id' => $levelId, 'menu_id' => $menuId], $akses, ['created_at' => now(), 'updated_at' => now()]);
                }
            }
            if ($menuRows) {
                DB::table('level_menu')->insert($menuRows);
            }

            DB::commit();
            UserActivityLogger::log('ubah', 'administrator', 'level', "Menyimpan hak akses Level: {$this->nama}", 'Level', $levelId, $this->nama);
            session()->flash('success', 'Level berhasil disimpan.');
            $this->closeModal();
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $level = DB::table('level')->find($id);
        if (! $level) {
            return;
        }

        // 3 level inti (Super Admin/Admin/Operator) gak boleh dihapus --
        // dirujuk langsung by nama di beberapa titik kode (default level
        // pengguna baru, dst). FK pengguna.level_id (onDelete restrict)
        // juga sudah menolak hapus level yg lagi dipakai pengguna manapun.
        if (in_array($level->nama, self::LEVEL_INTI, true)) {
            session()->flash('error', 'Level inti (' . $level->nama . ') tidak dapat dihapus.');
            return;
        }

        try {
            DB::table('level')->where('id', $id)->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            session()->flash('error', 'Level tidak dapat dihapus karena masih dipakai oleh pengguna.');
            return;
        }

        UserActivityLogger::log('hapus', 'administrator', 'level', "Menghapus Level: {$level->nama}", 'Level', $id, $level->nama);
        session()->flash('success', 'Level berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->level_id = null;
        $this->nama = '';
        $this->deskripsi = '';
        $this->tipe_scope = 'scoped';
        $this->modulAkses = [];
        $this->menuAkses = [];
    }
}
