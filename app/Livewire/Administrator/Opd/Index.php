<?php

namespace App\Livewire\Administrator\Opd;

use Livewire\Component;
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
 */
class Index extends Component
{
    use WithPagination;

    public $search = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $opds = DB::table('opd')
            ->where(function ($query) {
                $query->where('nama', 'like', '%' . $this->search . '%')
                      ->orWhere('kode', 'like', '%' . $this->search . '%');
            })
            ->orderBy('kode')
            ->paginate(10);

        return view('livewire.administrator.opd.index', [
            'opds' => $opds,
        ])->layout('layouts.app');
    }
}
