<?php

namespace App\Livewire\Persediaan\Ruangan;

use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Opd;
use App\Models\Ruangan;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Data Ruangan -- master unit internal OPD/UPT (mis. "Ruang Kepegawaian"),
 * dibangun 2026-08-15 sbg persiapan modul Operasional (Pemakaian/Penyaluran
 * barang, BELUM dibangun) -- distribusi barang dari gudang persediaan
 * OPD/UPT ke Ruangan tujuan. Sengaja dinamai "Ruangan" bukan "Bidang",
 * lihat docblock migrasi `create_ruangan_table` & model `Ruangan`.
 *
 * Pola CRUD flat scoped OPD/UPT (list+search+pagination+modal), SAMA
 * struktur dgn halaman list Pengadaan/Penerimaan Hibah -- picker OPD/UPT
 * di atas menentukan konteks, modal Tambah/Edit TIDAK py picker sendiri
 * (ikut konteks yg sedang dipilih, sama pola "Tambah Order Barang").
 */
class Index extends Component
{
    use ChecksMenuAction, WithPagination;

    #[Url]
    public $opdId = null;

    #[Url]
    public $unitKerjaId = null;

    #[Url]
    public $cari = '';

    public $isModalOpen = false;
    public $editId;
    public $kode;
    public $nama;
    public $statusAktif = true;

    public function updatingOpdId(): void
    {
        $this->resetPage();
    }

    public function updatedOpdId(): void
    {
        $this->unitKerjaId = null;
    }

    public function pilihUnitKerja($id)
    {
        $this->unitKerjaId = $id;
    }

    public function updatingUnitKerjaId(): void
    {
        $this->resetPage();
    }

    public function updatingCari(): void
    {
        $this->resetPage();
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

        $daftar = collect();

        if ($this->opdId) {
            $query = Ruangan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId);

            if ($this->cari) {
                $query->where(function ($q) {
                    $q->where('nama', 'like', "%{$this->cari}%")
                        ->orWhere('kode', 'like', "%{$this->cari}%");
                });
            }

            $daftar = $query->orderBy('nama')->paginate(10);
        }

        return view('livewire.persediaan.ruangan.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'daftar' => $daftar,
        ])->layout('layouts.app');
    }

    public function bukaTambah()
    {
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_tambah')) {
            return;
        }

        $this->resetForm();
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $item = Ruangan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->editId = $item->id;
        $this->kode = $item->kode;
        $this->nama = $item->nama;
        $this->statusAktif = $item->status_aktif;
        $this->isModalOpen = true;
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->editId ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $this->validate([
            'nama' => 'required|string|max:100',
        ]);

        $nama = trim($this->nama);

        if ($this->editId) {
            $item = Ruangan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($this->editId);
            if (! $item) {
                session()->flash('error', 'Anda tidak memiliki akses ke data ini.');
                $this->closeModal();
                return;
            }

            // Kode SENGAJA tidak ikut diubah di sini -- dikunci permanen
            // sejak dibuat (dikoreksi user 2026-08-15: auto-generate, bukan
            // isian bebas -- kalau boleh diedit ulang risiko duplikat lagi).
            $item->update([
                'nama' => $nama,
                'status_aktif' => $this->statusAktif,
            ]);

            UserActivityLogger::log('ubah', 'persediaan', 'ruangan', "Mengubah data Ruangan: {$nama}", 'Ruangan', $item->id, $nama);
            session()->flash('success', 'Data Ruangan berhasil diperbarui.');
        } else {
            $item = $this->simpanRuanganDenganRetryKode([
                'opd_id' => $this->opdId,
                'unit_kerja_id' => $this->unitKerjaId,
                'nama' => $nama,
                'status_aktif' => $this->statusAktif,
                'dibuat_oleh' => auth()->id(),
            ]);

            UserActivityLogger::log('tambah', 'persediaan', 'ruangan', "Menambah data Ruangan baru: {$nama} ({$item->kode})", 'Ruangan', $item->id, $nama);
            session()->flash('success', "Data Ruangan berhasil ditambahkan ({$item->kode}).");
        }

        $this->closeModal();
    }

    /**
     * Kode AUTO-GENERATE, format `{kode opd}.{kode UPT atau 'OPD'}.{4 digit
     * urut}` -- BUKAN isian manual lagi (dikoreksi user 2026-08-15: "supaya
     * tidak terjadi duplikat"). Urut dihitung per prefix kode
     * (bukan global) supaya nomor tetap rapi dan tidak bertabrakan. Unique constraint
     * DB (migrasi `auto_generate_kode_ruangan`) jadi wasit akhir kalau ada
     * race condition, retry diam2 -- pola SAMA PERSIS
     * `simpanBaruDenganRetryNoOrder()` Pengadaan/`simpanBaruDenganRetryNoRka()` RKA.
     */
    private function generateKodeRuangan(): string
    {
        $kodeOpd = Opd::find($this->opdId)?->kode ?? 'OPD';
        $kodeUnit = $this->unitKerjaId ? (UnitKerja::find($this->unitKerjaId)?->kode ?? 'UPT') : 'OPD';
        $prefix = "{$kodeOpd}.{$kodeUnit}.";
        // Dihitung per prefix, bukan per unit -- banyak UPT berbagi kode yang sama.
        $urutan = Ruangan::where('kode', 'like', $prefix . '%')->pluck('kode')
            ->map(fn ($kode) => (int) substr($kode, strlen($prefix)))->max() + 1;

        return $prefix . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    private function simpanRuanganDenganRetryKode(array $data, int $percobaan = 0): Ruangan
    {
        $data['kode'] = $this->generateKodeRuangan();

        try {
            return Ruangan::create($data);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'kode') && $percobaan < 5) {
                return $this->simpanRuanganDenganRetryKode($data, $percobaan + 1);
            }
            throw $e;
        }
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $item = Ruangan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $item->delete();
        UserActivityLogger::log('hapus', 'persediaan', 'ruangan', "Menghapus data Ruangan: {$item->nama}", 'Ruangan', $id, $item->nama);
        session()->flash('success', 'Data Ruangan berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    private function resetForm()
    {
        $this->editId = null;
        $this->kode = null;
        $this->nama = null;
        $this->statusAktif = true;
    }
}
