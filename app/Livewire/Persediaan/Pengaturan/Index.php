<?php

namespace App\Livewire\Persediaan\Pengaturan;

use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Opd;
use App\Services\UserActivityLogger;
use Livewire\Component;

/**
 * "Pengaturan Aplikasi" (Persediaan > Konfigurasi, 2026-08-16) -- BEDA dari
 * `Administrator\Pengaturan\Index` (route `admin.pengaturan.index`, itu
 * Periode Stok Opname). Ini murni koreksi No. Telepon/Alamat OPD sendiri --
 * `Administrator\Opd\Index` sudah dikunci read-only total (data OPD wajib
 * dari sinkronisasi apisimak), tapi apisimak belum tentu isi kontak lengkap,
 * jadi OPD tetap butuh 1 tempat utk melengkapinya demi kebutuhan cetak
 * laporan (BAP dst yg butuh kop surat).
 *
 * ATURAN KERAS isolasi OPD-vs-UPT (CLAUDE.md §"Data OPD-level yg BUKAN
 * wewenang UPT"): Alamat/Telepon itu atribut OPD, BUKAN UPT -- user
 * UPT-scoped diblok TOTAL (bukan cuma disembunyikan), sama pola dgn
 * `StrukturAnggaran` level 5 / `PejabatOpd` historis. OPD-scoped otomatis
 * terkunci ke OPD miliknya sendiri (gak ada picker). Super Admin/Admin
 * bebas pilih OPD mana pun lewat `<x-searchable-select>`.
 */
class Index extends Component
{
    use ChecksMenuAction;

    public $opdId;
    public $telepon;
    public $alamat;

    public bool $terkunciUpt = false;

    public function mount(): void
    {
        $user = auth()->user();

        if ($user->unitKerjaScopeId()) {
            $this->terkunciUpt = true;

            return;
        }

        $opdScope = $user->opdScopeId();
        if ($opdScope) {
            $this->opdId = $opdScope;
            $this->muatDariOpd();
        }
    }

    public function updatedOpdId(): void
    {
        $this->muatDariOpd();
    }

    private function muatDariOpd(): void
    {
        $opd = $this->opdId ? Opd::find($this->opdId) : null;
        $this->telepon = $opd?->telepon;
        $this->alamat = $opd?->alamat;
    }

    public function simpan(): void
    {
        if ($this->terkunciUpt) {
            session()->flash('error', 'Data Alamat/Telepon adalah atribut level OPD, bukan wewenang UPT.');

            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $user = auth()->user();
        $opdScope = $user->opdScopeId();
        if ($opdScope) {
            // Non-super-admin/non-admin tidak bisa ubah OPD lain -- kunci ke scope-nya sendiri.
            $this->opdId = $opdScope;
        }

        $this->validate([
            'opdId' => 'required|exists:opd,id',
            'telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        $opd = Opd::findOrFail($this->opdId);
        $opd->update([
            'telepon' => $this->telepon,
            'alamat' => $this->alamat,
        ]);

        UserActivityLogger::log(
            'ubah', 'persediaan', 'pengaturan',
            "Mengubah kontak OPD: {$opd->nama}",
            'Opd', $opd->id, $opd->nama,
        );

        session()->flash('success', 'Data kontak OPD berhasil disimpan.');
    }

    public function render()
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();

        return view('livewire.persediaan.pengaturan.index', [
            'istimewa' => $istimewa,
            'opd' => $this->opdId ? Opd::find($this->opdId) : null,
            'opds' => $istimewa ? Opd::where('status_aktif', true)->orderBy('nama')->get() : collect(),
        ])->layout('layouts.app');
    }
}
