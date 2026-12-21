<?php

namespace App\Livewire\Persediaan\DataPejabat;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Models\DataPejabat;
use App\Models\DataPengurusPekerjaan;
use App\Models\Opd;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Data Pejabat (Pimpinan + Bendahara), 1 baris per OPD/UPT -- desain BARU
 * 2026-08-08 hasil diskusi user, gantikan total konsep `pejabat_opd` lama
 * (yg py 4 peran + no_sk, sudah dihapus dari Administrator). Field no_sk/
 * tgl_sk SENGAJA tidak ada (dikonfirmasi user diabaikan). Cascading picker
 * OPD->UPT (pola ATURAN KERAS) -- user OPD/UPT-scoped otomatis terkunci ke
 * datanya sendiri, Super Admin/Admin pakai picker manual.
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use ChecksMenuAction;

    public $opdId = null;

    public $unitKerjaId = null;

    public $pejabatId;
    public $pimpinanPegawaiId;
    public $bendaharaPegawaiId;
    public $pimpinanJabatan = '';
    public $bendaharaJabatan = '';

    // ── Tambah Pegawai langsung dari halaman ini ──
    public bool $pegawaiModalOpen = false;
    public string $isiUntuk = 'pimpinan';
    public int $pegawaiKeySeq = 0;

    public function mount(): void
    {
        // Hook trait baru jalan SESUDAH mount(), padahal datanya dimuat di sini.
        $this->pakaiOpdAktif();
        $this->muatDataPejabat();
    }

    public function updatedOpdId(): void
    {
        $this->unitKerjaId = null;
        $this->muatDataPejabat();
    }

    public function pilihUnitKerja($id)
    {
        $this->unitKerjaId = $id;
        $this->muatDataPejabat();
    }

    private function muatDataPejabat(): void
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();

        if (! $istimewa) {
            $this->opdId = $user->pegawai?->opd_id;
            $this->unitKerjaId = $user->unitKerjaScopeId();
        }

        $item = ($this->opdId)
            ? DataPejabat::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->first()
            : null;

        $this->pejabatId = $item?->id;
        $this->pimpinanPegawaiId = $item?->pimpinan_pegawai_id;
        $this->bendaharaPegawaiId = $item?->bendahara_pegawai_id;

        $unit = $this->unitKerjaId ? UnitKerja::find($this->unitKerjaId) : ($this->opdId ? Opd::find($this->opdId) : null);
        $bawaan = fn (string $k) => $unit ? DataPengurusPekerjaan::jabatanBawaan($k, $unit->nama, (bool) $this->unitKerjaId) : '';
        $this->pimpinanJabatan = $item?->pimpinan_jabatan ?: $bawaan('pimpinan');
        $this->bendaharaJabatan = $item?->bendahara_jabatan ?: $bawaan('bendahara');
    }

    public function render()
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();

        $opd = $this->opdId ? Opd::find($this->opdId) : null;
        $unitKerjaList = $opd ? UnitKerja::where('opd_id', $opd->id)->where('status_aktif', true)->orderBy('nama')->get() : collect();
        $unitKerjaTerpilih = $this->unitKerjaId ? UnitKerja::find($this->unitKerjaId) : null;

        $pegawaiList = collect();

        if ($opd) {
            $pegawaiList = Pegawai::where('opd_id', $opd->id)
                ->when($this->unitKerjaId, fn ($q) => $q->where('unit_kerja_id', $this->unitKerjaId), fn ($q) => $q->whereNull('unit_kerja_id'))
                ->where('status_aktif', true)
                ->orderBy('nama')
                ->get();
        }

        return view('livewire.persediaan.data-pejabat.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'pegawaiList' => $pegawaiList,
        ])->layout('layouts.app');
    }

    public function bukaPegawai(string $untuk): void
    {
        if (! $this->izinkanRute('persediaan.data-pegawai.index', 'boleh_tambah')) {
            session()->flash('error', 'Anda tidak memiliki izin menambah Data Pegawai.');
            return;
        }
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $this->isiUntuk = $untuk === 'bendahara' ? 'bendahara' : 'pimpinan';
        $this->pegawaiKeySeq++; // pemilih pegawai dimuat ulang tiap dibuka
        $this->pegawaiModalOpen = true;
    }

    #[On('pegawai-dipilih')]
    public function pegawaiDitambahkan($pegawaiId): void
    {
        $this->{$this->isiUntuk . 'PegawaiId'} = $pegawaiId;
        $this->pegawaiModalOpen = false;
        session()->flash('success', 'Pegawai ditambahkan dan dipilih. Klik Simpan.');
    }

    public function simpan()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $this->validate([
            'pimpinanPegawaiId' => 'nullable|exists:pegawai,id,deleted_at,NULL',
            'bendaharaPegawaiId' => 'nullable|exists:pegawai,id,deleted_at,NULL',
            'pimpinanJabatan' => 'nullable|string|max:200',
            'bendaharaJabatan' => 'nullable|string|max:200',
        ]);

        DataPejabat::updateOrCreate(
            ['opd_id' => $this->opdId, 'unit_kerja_id' => $this->unitKerjaId],
            [
                'pimpinan_pegawai_id' => $this->pimpinanPegawaiId ?: null,
                'bendahara_pegawai_id' => $this->bendaharaPegawaiId ?: null,
                'pimpinan_jabatan' => trim((string) $this->pimpinanJabatan) ?: null,
                'bendahara_jabatan' => trim((string) $this->bendaharaJabatan) ?: null,
                'dibuat_oleh' => auth()->id(),
            ]
        );

        UserActivityLogger::log('ubah', 'persediaan', 'data-pejabat', 'Menyimpan Data Pejabat (Pimpinan/Bendahara)', 'DataPejabat', $this->opdId, null);
        session()->flash('success', 'Data Pejabat berhasil disimpan.');
    }
}
