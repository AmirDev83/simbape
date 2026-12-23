<?php

namespace App\Livewire\Administrator\Opd;

use App\Livewire\Concerns\ChecksMenuAction;
use App\Services\UserActivityLogger;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

/**
 * ⚠️ READ-ONLY TOTAL (2026-08-16, keputusan user) -- OPD wajib bersumber
 * dari sinkronisasi apisimak (`ApisimakSyncService::syncOpdUpt()`, menu
 * Integrasi apisimak). TIDAK ADA Tambah/Edit/Hapus sama sekali lagi di sini
 * (sempat cuma Tambah yg dimatikan, lalu user minta Edit+Hapus ikut
 * dimatikan juga -- kalau Alamat/No Telp OPD perlu dikoreksi utk kebutuhan
 * laporan, itu di `Persediaan\Pengaturan\Index` [route
 * `persediaan.pengaturan.index`], BUKAN di sini).
 *
 * Pengecualian (2026-12-21): status Aktif/Nonaktif bisa diubah Super Admin
 * dan Admin. OPD nonaktif hilang dari pilihan OPD; datanya tetap ada.
 */
class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function bolehUbahStatus(): bool
    {
        $pengguna = auth()->user();

        return ($pengguna->isSuperAdmin() || $pengguna->isAdmin()) && $this->izinkan('boleh_ubah');
    }

    public function ubahStatus($id): void
    {
        if (! $this->bolehUbahStatus()) {
            session()->flash('error', 'Anda tidak memiliki izin mengubah status OPD.');
            return;
        }

        $opd = DB::table('opd')->where('id', $id)->first();
        if (! $opd) {
            return;
        }

        $aktif = ! $opd->status_aktif;
        DB::table('opd')->where('id', $id)->update(['status_aktif' => $aktif, 'updated_at' => now()]);
        $status = $aktif ? 'Aktif' : 'Nonaktif';
        UserActivityLogger::log('ubah', 'administrator', 'opd', "Mengubah status OPD {$opd->nama} menjadi {$status}", 'Opd', $id, $opd->nama);
        session()->flash('success', "{$opd->nama} sekarang {$status}.");
    }

    public function render()
    {
        $opds = DB::table('opd')
            ->where(function ($query) {
                $query->where('nama', 'like', '%' . $this->search . '%')
                      ->orWhere('kode', 'like', '%' . $this->search . '%');
            })
            ->orderBy('kode')
            ->paginate($this->perPage);

        return view('livewire.administrator.opd.index', [
            'opds' => $opds,
        ])->layout('layouts.app');
    }
}
