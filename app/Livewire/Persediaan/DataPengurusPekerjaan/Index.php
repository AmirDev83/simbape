<?php

namespace App\Livewire\Persediaan\DataPengurusPekerjaan;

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
 * Data Pengurus Pekerjaan -- 5 jabatan transaksi (Pengguna Anggaran, Kuasa
 * PA, Pejabat Penatausahaan Barang, Pengurus Barang, PPK), assignment
 * PERMANEN per OPD/UPT (dikonfirmasi user 2026-08-08 -- bukan diisi ulang
 * tiap transaksi). Dipakai sbg sumber pilihan di form Pengadaan/RKA nanti.
 * Pola Opsi B: 1 baris per jabatan (`jabatan` enum + `pegawai_id`), mudah
 * diperluas kalau nambah jabatan baru tanpa migrasi kolom.
 *
 * ⚠️ `pptk` di-rename jadi `ppk` (Pejabat Pembuat Komitmen) 2026-08-08 --
 * salah label sejak awal, dikonfirmasi user (lihat migrasi
 * `2026_08_08_280001`). PPK jg satu-satunya jabatan yg picker pegawainya
 * LINTAS OPD (`DataPengurusPekerjaan::JABATAN_LINTAS_OPD`) -- 1 orang PPK
 * bisa ditugaskan di banyak OPD sekaligus, jadi gak dibatasi ke opd_id yg
 * sedang dibuka spt 4 jabatan lain.
 */
class Index extends Component
{
    use ChecksMenuAction;

    #[Url]
    public $opdId = null;

    #[Url]
    public $unitKerjaId = null;

    public $isModalOpen = false;
    public $jabatanDipilih;
    public $pegawaiId;

    /**
     * Toggle "cari & tambah pegawai baru via NIP" di modal PPK -- dipakai
     * kalau calon PPK belum pernah ditambahkan OPD MANA PUN ke tabel
     * pegawai lokal (jadi gak muncul di picker lintas-OPD yg cuma nyari
     * dari data yg sudah ada). Cuma relevan utk PPK (jabatan lain sudah
     * py alur sendiri lewat Data Pegawai di masing2 OPD).
     */
    public bool $tampilkanCariBaru = false;

    public function updatedOpdId(): void
    {
        $this->unitKerjaId = null;
    }

    public function pilihUnitKerja($id)
    {
        $this->unitKerjaId = $id;
    }

    public function render()
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();

        if (! $istimewa) {
            $this->opdId = $user->pegawai?->opd_id;
            $this->unitKerjaId = $user->unitKerjaScopeId();
        }

        $opd = $this->opdId ? Opd::find($this->opdId) : null;
        $unitKerjaList = $opd ? UnitKerja::where('opd_id', $opd->id)->where('status_aktif', true)->orderBy('nama')->get() : collect();
        $unitKerjaTerpilih = $this->unitKerjaId ? UnitKerja::find($this->unitKerjaId) : null;

        $pegawaiList = collect();
        $assigned = collect();

        if (in_array($this->jabatanDipilih, DataPengurusPekerjaan::JABATAN_LINTAS_OPD, true)) {
            // PPK: cari lintas OPD, bukan cuma OPD yg sedang dibuka -- 1 orang
            // bisa jadi PPK di banyak OPD sekaligus (dikonfirmasi user).
            $pegawaiList = Pegawai::with('opd')
                ->where('status_aktif', true)
                ->orderBy('nama')
                ->get()
                ->map(function ($p) {
                    $p->nama = $p->nama . ($p->opd?->nama ? ' — ' . $p->opd->nama : '');
                    return $p;
                });
        } elseif ($opd) {
            $pegawaiList = Pegawai::where('opd_id', $opd->id)
                ->when($this->unitKerjaId, fn ($q) => $q->where('unit_kerja_id', $this->unitKerjaId), fn ($q) => $q->whereNull('unit_kerja_id'))
                ->where('status_aktif', true)
                ->orderBy('nama')
                ->get();
        }

        if ($opd) {
            $assigned = DataPengurusPekerjaan::where('opd_id', $opd->id)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->with('pegawai')
                ->get()
                ->keyBy('jabatan');
        }

        return view('livewire.persediaan.data-pengurus-pekerjaan.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'pegawaiList' => $pegawaiList,
            'jabatanList' => DataPengurusPekerjaan::JABATAN,
            'assigned' => $assigned,
        ])->layout('layouts.app');
    }

    public function bukaModal($jabatan)
    {
        if (! array_key_exists($jabatan, DataPengurusPekerjaan::JABATAN)) {
            return;
        }

        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $existing = DataPengurusPekerjaan::where('opd_id', $this->opdId)
            ->where('unit_kerja_id', $this->unitKerjaId)
            ->where('jabatan', $jabatan)
            ->first();

        $this->jabatanDipilih = $jabatan;
        $this->pegawaiId = $existing?->pegawai_id;
        $this->tampilkanCariBaru = false;
        $this->isModalOpen = true;
    }

    public function bukaCariBaru(): void
    {
        $this->tampilkanCariBaru = true;
    }

    #[On('pegawai-dipilih')]
    public function pegawaiBaruDitambahkan($pegawaiId): void
    {
        $this->pegawaiId = $pegawaiId;
        $this->tampilkanCariBaru = false;
    }

    public function simpan()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            $this->closeModal();
            return;
        }

        $this->validate([
            'pegawaiId' => 'required|exists:pegawai,id',
        ]);

        DataPengurusPekerjaan::updateOrCreate(
            ['opd_id' => $this->opdId, 'unit_kerja_id' => $this->unitKerjaId, 'jabatan' => $this->jabatanDipilih],
            ['pegawai_id' => $this->pegawaiId, 'dibuat_oleh' => auth()->id()]
        );

        UserActivityLogger::log('ubah', 'persediaan', 'data-pengurus-pekerjaan', "Menetapkan " . DataPengurusPekerjaan::JABATAN[$this->jabatanDipilih], 'DataPengurusPekerjaan', $this->opdId, null);
        session()->flash('success', 'Data Pengurus Pekerjaan berhasil disimpan.');
        $this->closeModal();
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->jabatanDipilih = null;
        $this->pegawaiId = null;
        $this->tampilkanCariBaru = false;
        $this->resetValidation();
    }
}
