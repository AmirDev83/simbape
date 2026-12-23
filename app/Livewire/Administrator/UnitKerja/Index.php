<?php

namespace App\Livewire\Administrator\UnitKerja;

use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

/**
 * ⚠️ READ-ONLY TOTAL (2026-08-16, keputusan user, sama alasan dgn
 * `Administrator\Opd\Index`) -- Unit Kerja wajib bersumber dari
 * sinkronisasi apisimak. TIDAK ADA Tambah/Edit/Hapus di sini.
 */
class Index extends Component
{
    use WithPagination, DenganPerPage;

    public $search = '';
    public $filterOpd = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterOpd()
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();

        $query = DB::table('unit_kerja')
            ->leftJoin('opd', 'unit_kerja.opd_id', '=', 'opd.id')
            ->select('unit_kerja.*', 'opd.nama as nama_opd', 'opd.kode as kode_opd');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('unit_kerja.nama', 'like', '%' . $this->search . '%')
                  ->orWhere('unit_kerja.kode', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterOpd) {
            $query->where('unit_kerja.opd_id', $this->filterOpd);
        }

        // FSD §1.3a: UPT-scoped cuma lihat unit_kerja miliknya sendiri;
        // OPD-scoped murni lihat semua unit_kerja di bawah opd-nya.
        $user->applyScopeToUnitKerjaTable($query, 'unit_kerja.opd_id', 'unit_kerja.id');

        $unitKerjas = $query->orderBy('opd.kode')->orderBy('unit_kerja.kode')->paginate($this->perPage);

        $opdScope = $user->opdScopeId();
        $opdDropdownScope = $opdScope ?: ($user->unitKerjaScopeId() ? $user->pegawai?->opd_id : null);

        $opds = DB::table('opd')
            ->where('status_aktif', true)
            ->when($opdDropdownScope, fn ($q) => $q->where('id', $opdDropdownScope))
            ->orderBy('kode')
            ->get();

        return view('livewire.administrator.unit-kerja.index', [
            'unitKerjas' => $unitKerjas,
            'opds' => $opds,
        ])->layout('layouts.app');
    }
}
