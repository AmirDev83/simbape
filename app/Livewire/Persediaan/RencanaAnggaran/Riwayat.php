<?php

namespace App\Livewire\Persediaan\RencanaAnggaran;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;

/** Menu "Import RKA" (Super Admin): riwayat import + tombol buka modal `ImportRka`. */
class Riwayat extends Component
{
    use WithPagination, DenganPerPage;

    public function mount(): void
    {
        $this->pastikanSuperAdmin();
    }

    private function pastikanSuperAdmin(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403, 'Import RKA hanya untuk Super Admin.');
    }

    public function unduh(int $id)
    {
        $this->pastikanSuperAdmin();
        $r = DB::table('riwayat_import_rka')->where('id', $id)->first();

        if (! $r?->path_file || ! Storage::disk('dokumen_internal')->exists($r->path_file)) {
            session()->flash('error', 'File import tidak tersedia.');

            return;
        }

        return Storage::disk('dokumen_internal')->download($r->path_file, $r->nama_file);
    }

    #[On('rka-diimport')]
    public function setelahImport(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.persediaan.rencana-anggaran.riwayat', [
            'daftar' => DB::table('riwayat_import_rka as r')
                ->leftJoin('pengguna', 'pengguna.id', '=', 'r.dibuat_oleh')
                ->leftJoin('pegawai', 'pegawai.id', '=', 'pengguna.pegawai_id')
                ->select('r.*', 'pengguna.username', 'pegawai.nama as nama_pegawai')
                ->orderByDesc('r.id')
                ->paginate($this->perPage),
        ])->layout('layouts.app');
    }
}
