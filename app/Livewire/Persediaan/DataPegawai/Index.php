<?php

namespace App\Livewire\Persediaan\DataPegawai;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;

/**
 * Data Pegawai versi Persediaan (2026-08-08, diminta user) -- SAMA PERSIS
 * dgn `Administrator\Pegawai\Index` (list/cari/edit/tambah via NIP), cuma
 * ditaruh di modul Persediaan supaya Operator OPD/UPT (yg gak py akses
 * modul Administrator) bisa kelola pegawai sendiri, gak melulu nunggu
 * Super Admin. Isolasi otomatis lewat `applyScope()` (list) + picker OPD
 * dikunci di `Shared\PilihPegawaiOpd\Index` (tambah) -- ATURAN KERAS §1.
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use WithPagination, DenganPerPage, ChecksMenuAction;

    public $search = '';

    public $opdId = null;

    public $unitKerjaId = null;
    public $isModalOpen = false;

    public $pegawai_id;
    public $nama;
    public $jabatan;
    public $jenis_kelamin;
    public $status_aktif = true;

    public $isAddModalOpen = false;

    // Sama pola dgn `Administrator\Pegawai\Index` (2026-08-10) -- counter
    // `wire:key` biar komponen anak `PilihPegawaiOpd` remount BENERAN tiap
    // modal "Tambah" dibuka (mount()-nya jalan ulang), walau wrapper modal
    // sendiri sekarang `x-show` persisten (gak di-@if lagi).
    public $tambahKeySeq = 0;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = DB::table('pegawai')
            ->leftJoin('opd', 'pegawai.opd_id', '=', 'opd.id')
            ->leftJoin('unit_kerja', 'pegawai.unit_kerja_id', '=', 'unit_kerja.id')
            ->select('pegawai.*', 'opd.nama as nama_opd', 'unit_kerja.nama as nama_unit_kerja')
            ->whereNull('pegawai.deleted_at')
            ->where(function ($q) {
                $q->where('pegawai.nama', 'like', '%' . $this->search . '%')
                  ->orWhere('pegawai.nip', 'like', '%' . $this->search . '%')
                  ->orWhere('pegawai.jabatan', 'like', '%' . $this->search . '%');
            });

        auth()->user()->applyScope($query, 'pegawai.opd_id', 'pegawai.unit_kerja_id');

        $istimewa = auth()->user()->isSuperAdmin() || auth()->user()->isAdmin();
        if ($istimewa) {
            $query->where('pegawai.opd_id', $this->opdId)->where('pegawai.unit_kerja_id', $this->unitKerjaId);
        }

        $pegawais = $query->orderBy('pegawai.nama')->paginate($this->perPage);

        return view('livewire.persediaan.data-pegawai.index', [
            'pegawais' => $pegawais,
            'istimewa' => $istimewa,
            'opd' => $this->opdId ? \App\Models\Opd::find($this->opdId) : null,
        ])->layout('layouts.app');
    }

    private function findInScope($id)
    {
        $query = DB::table('pegawai')->where('id', $id)->whereNull('deleted_at');

        auth()->user()->applyScope($query, 'opd_id', 'unit_kerja_id');

        return $query->first();
    }

    public function edit($id)
    {
        $pegawai = $this->findInScope($id);
        if ($pegawai) {
            $this->pegawai_id = $pegawai->id;
            $this->nama = $pegawai->nama;
            $this->jabatan = $pegawai->jabatan;
            $this->jenis_kelamin = $pegawai->jenis_kelamin;
            $this->status_aktif = (bool) $pegawai->status_aktif;
            $this->isModalOpen = true;
        }
    }

    /** Aktif/Nonaktif langsung dari kolom Status, tanpa membuka form. */
    public function ubahStatus($id): void
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $pegawai = $this->findInScope($id);
        if (! $pegawai) {
            session()->flash('error', 'Anda tidak memiliki akses ke pegawai ini.');
            return;
        }

        $aktif = ! $pegawai->status_aktif;
        DB::table('pegawai')->where('id', $id)->update(['status_aktif' => $aktif, 'updated_at' => now()]);
        $status = $aktif ? 'Aktif' : 'Nonaktif';
        UserActivityLogger::log('ubah', 'persediaan', 'data-pegawai', "Mengubah status pegawai {$pegawai->nama} menjadi {$status}", 'Pegawai', $id, $pegawai->nama);
        session()->flash('success', "{$pegawai->nama} sekarang {$status}.");
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            $this->closeModal();
            return;
        }

        if (! $this->findInScope($this->pegawai_id)) {
            session()->flash('error', 'Anda tidak memiliki akses ke pegawai ini.');
            $this->closeModal();
            return;
        }

        $this->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'nullable|string|max:255',
            'jenis_kelamin' => 'nullable|in:L,P',
        ]);

        DB::table('pegawai')->where('id', $this->pegawai_id)->update([
            'nama' => $this->nama,
            'jabatan' => $this->jabatan,
            'jenis_kelamin' => $this->jenis_kelamin ?: null,
            'updated_at' => now(),
        ]);

        UserActivityLogger::log('ubah', 'persediaan', 'data-pegawai', "Mengubah data pegawai: {$this->nama}", 'Pegawai', $this->pegawai_id, $this->nama);
        session()->flash('success', 'Data pegawai berhasil diperbarui.');
        $this->closeModal();
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $pegawai = $this->findInScope($id);
        if (! $pegawai) {
            session()->flash('error', 'Anda tidak memiliki akses ke pegawai ini.');
            return;
        }

        // Riwayat dokumen boleh; yang ditolak hanya tugas yang masih berjalan.
        if ($tugas = \App\Models\Pegawai::tugasAktif((int) $id)) {
            session()->flash('error', "{$pegawai->nama} masih bertugas di: " . implode(', ', $tugas) . '. Ganti atau lepaskan dulu tugasnya, baru hapus.');
            return;
        }

        \App\Models\Pegawai::findOrFail($id)->delete(); // soft delete: nama tetap ada di dokumen lama
        UserActivityLogger::log('hapus', 'persediaan', 'data-pegawai', "Menghapus data pegawai: {$pegawai->nama}", 'Pegawai', $id, $pegawai->nama);
        session()->flash('success', 'Data pegawai berhasil dihapus.');
    }

    public function bukaTambah()
    {
        if ($this->tolakJikaTidakBoleh('boleh_tambah')) {
            return;
        }

        $this->tambahKeySeq++;
        $this->isAddModalOpen = true;
    }

    #[On('pegawai-dipilih')]
    public function pegawaiDitambahkan(): void
    {
        $this->isAddModalOpen = false;
        session()->flash('success', 'Pegawai berhasil ditambahkan ke master data.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->isAddModalOpen = false;
        $this->pegawai_id = null;
        $this->nama = '';
        $this->jabatan = '';
        $this->jenis_kelamin = '';
        $this->status_aktif = true;
        $this->resetValidation();
    }
}
