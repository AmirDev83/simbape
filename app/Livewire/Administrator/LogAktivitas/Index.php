<?php

namespace App\Livewire\Administrator\LogAktivitas;

use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use App\Livewire\Concerns\ChecksMenuAction;

class Index extends Component
{
    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';
    public $filterAksi = '';
    public $filterTanggal = '';

    public $detailModalOpen = false;
    public $detailLogId;

    public function updatingSearch() { $this->resetPage(); }
    public function updatingFilterAksi() { $this->resetPage(); }
    public function updatingFilterTanggal() { $this->resetPage(); }

    public function render()
    {
        $query = DB::table('log_aktivitas')
            ->orderByDesc('created_at');

        if ($this->search) {
            $query->where(function($q) {
                $q->where('nama_pengguna', 'like', '%' . $this->search . '%')
                  ->orWhere('keterangan', 'like', '%' . $this->search . '%')
                  ->orWhere('modul', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterAksi) {
            $query->where('aksi', $this->filterAksi);
        }

        if ($this->filterTanggal) {
            $query->whereDate('created_at', $this->filterTanggal);
        }

        $logs = $query->paginate($this->perPage);

        $detailLog = $this->detailLogId ? DB::table('log_aktivitas')->find($this->detailLogId) : null;
        $nilaiLama = $detailLog?->nilai_lama ? json_decode($detailLog->nilai_lama, true) : null;
        $nilaiBaru = $detailLog?->nilai_baru ? json_decode($detailLog->nilai_baru, true) : null;
        $kunciGabungan = collect(array_keys($nilaiLama ?? []))->merge(array_keys($nilaiBaru ?? []))->unique()->values();

        return view('livewire.administrator.log-aktivitas.index', [
            'logs' => $logs,
            'detailLog' => $detailLog,
            'nilaiLama' => $nilaiLama,
            'nilaiBaru' => $nilaiBaru,
            'kunciGabungan' => $kunciGabungan,
        ])->layout('layouts.app');
    }

    public function bukaDetail($id)
    {
        $this->detailLogId = $id;
        $this->detailModalOpen = true;
    }

    public function closeDetailModal()
    {
        $this->detailModalOpen = false;
        $this->detailLogId = null;
    }

    public function hapusSemua()
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        DB::table('log_aktivitas')->truncate();
        session()->flash('success', 'Semua log aktivitas berhasil dihapus.');
    }
}
