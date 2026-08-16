<?php

namespace App\Livewire\Administrator\Pegawai;

use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Halaman CRUD Data Pegawai berdiri sendiri (FSD §6.1b, backlog susulan) —
 * list/cari/edit semua pegawai yang sudah ada di master lokal. Menambah
 * pegawai BARU tetap lewat komponen reusable `CariPegawaiNip`/
 * `PilihPegawaiOpd` di form lain (Tambah Pengguna, nanti Master Pejabat
 * OPD) -- di sini cuma di-embed utk kasus "tambah pegawai tanpa langsung
 * bikin akun". Field opd_id/unit_kerja_id/nip SENGAJA tidak bisa diedit
 * dari sini (identitas & penempatan pegawai) -- kalau salah, hapus & tambah
 * ulang lewat NIP supaya konsisten dgn data apisimak/isolasi OPD-UPT.
 */
class Index extends Component
{
    use WithPagination, ChecksMenuAction;

    public $search = '';
    public $isModalOpen = false;

    public $pegawai_id;
    public $nama;
    public $jabatan;
    public $jenis_kelamin;
    public $status_aktif = true;

    public $isAddModalOpen = false;

    // Modal "Tambah" sekarang `x-show`+Alpine persisten (2026-08-10, gak
    // di-@if lagi spt sebelumnya) -- komponen anak `PilihPegawaiOpd` yg
    // di-embed di dalamnya BUTUH remount BENERAN tiap dibuka (biar mount()
    // nya jalan ulang, state pilihan OPD/pegawai sebelumnya gak nyangkut),
    // padahal wrapper-nya sendiri gak lagi dihancur-bikin-ulang. Counter ini
    // dipakai sbg `wire:key` nomor unik yg WAJIB naik tiap `bukaTambah()`
    // dipanggil, biar Livewire paksa buang instance lama & mount yg baru.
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
            ->where(function ($q) {
                $q->where('pegawai.nama', 'like', '%' . $this->search . '%')
                  ->orWhere('pegawai.nip', 'like', '%' . $this->search . '%')
                  ->orWhere('pegawai.jabatan', 'like', '%' . $this->search . '%');
            });

        auth()->user()->applyScope($query, 'pegawai.opd_id', 'pegawai.unit_kerja_id');

        $pegawais = $query->orderBy('pegawai.nama')->paginate(15);

        return view('livewire.administrator.pegawai.index', [
            'pegawais' => $pegawais,
        ])->layout('layouts.app');
    }

    private function findInScope($id)
    {
        $query = DB::table('pegawai')->where('id', $id);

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
            'status_aktif' => $this->status_aktif,
            'updated_at' => now(),
        ]);

        UserActivityLogger::log('ubah', 'administrator', 'pegawai', "Mengubah data pegawai: {$this->nama}", 'Pegawai', $this->pegawai_id, $this->nama);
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

        if (DB::table('pengguna')->where('pegawai_id', $id)->exists()) {
            session()->flash('error', 'Pegawai tidak dapat dihapus karena sudah terhubung ke akun pengguna.');
            return;
        }

        // ⚠️ FK ke pegawai di 3 tabel ini pakai ON DELETE RESTRICT (dicek
        // langsung ke DB, bukan cuma diasumsikan) -- kalau gak dicek eksplisit
        // di sini dulu, operator bakal lihat error mentah (exception SQL)
        // pas coba hapus pegawai yg masih dipakai, bukan pesan yg jelas
        // (ditemukan 2026-08-10, susulan diskusi PPTK RKA).
        if (DB::table('rencana_anggaran')->where('pptk_id', $id)->exists()) {
            session()->flash('error', 'Pegawai tidak dapat dihapus karena tercatat sebagai PPTK di salah satu RKA.');
            return;
        }

        if (DB::table('data_pejabat')->where('pimpinan_pegawai_id', $id)->orWhere('bendahara_pegawai_id', $id)->exists()) {
            session()->flash('error', 'Pegawai tidak dapat dihapus karena tercatat sebagai Pimpinan/Bendahara di Data Pejabat.');
            return;
        }

        if (DB::table('data_pengurus_pekerjaan')->where('pegawai_id', $id)->exists()) {
            session()->flash('error', 'Pegawai tidak dapat dihapus karena tercatat di Data Pengurus Pekerjaan (mis. PPK).');
            return;
        }

        DB::table('pegawai')->where('id', $id)->delete();
        UserActivityLogger::log('hapus', 'administrator', 'pegawai', "Menghapus data pegawai: {$pegawai->nama}", 'Pegawai', $id, $pegawai->nama);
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
