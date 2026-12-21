<?php

namespace App\Livewire\Persediaan\PanitiaPenerimaBarang;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Opd;
use App\Models\PanitiaPph;
use App\Models\PanitiaPphAnggota;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Panitia Penerima Barang (= Panitia Pemeriksa Hasil Pekerjaan/PPHP,
 * dikonfirmasi user 2026-08-09 sama persis, lihat doc-comment `PanitiaPph`)
 * -- 1 panitia AKTIF per OPD/UPT (SK + daftar anggota Ketua/Sekretaris/
 * Anggota), dipakai utk BAP serah terima barang.
 *
 * ⚠️ BEDA dari `Persediaan\DataPengurusPekerjaan\Index` -- itu 1 orang per
 * jabatan tanpa SK, ini kelompok (Ketua+N Anggota) dgn SK sendiri. Jangan
 * dicampur.
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use ChecksMenuAction;

    public $opdId = null;

    public $unitKerjaId = null;

    public $noSk;
    public $tglSk;

    public $pegawaiId;
    public $jabatanPanitia = 'anggota';

    public function updatedOpdId(): void
    {
        $this->unitKerjaId = null;
        $this->resetSkFields();
    }

    public function pilihUnitKerja($id)
    {
        $this->unitKerjaId = $id;
        $this->resetSkFields();
    }

    private function resetSkFields(): void
    {
        // noSk/tglSk di-null-kan biar `render()` narik ulang nilai SK
        // milik OPD/UPT yg baru dipilih (bukan kebawa nilai OPD sebelumnya)
        // -- lihat pola `?? ` di render().
        $this->noSk = null;
        $this->tglSk = null;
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

        $panitia = null;
        $pegawaiList = collect();

        if ($opd) {
            $panitia = PanitiaPph::where('opd_id', $opd->id)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->where('status_aktif', true)
                ->with('anggota.pegawai')
                ->first();

            $this->noSk = $this->noSk ?? $panitia?->no_sk;
            $this->tglSk = $this->tglSk ?? optional($panitia?->tgl_sk)->format('Y-m-d');

            $pegawaiList = Pegawai::where('opd_id', $opd->id)
                ->when($this->unitKerjaId, fn ($q) => $q->where('unit_kerja_id', $this->unitKerjaId), fn ($q) => $q->whereNull('unit_kerja_id'))
                ->where('status_aktif', true)
                ->orderBy('nama')
                ->get();
        }

        return view('livewire.persediaan.panitia-penerima-barang.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'panitia' => $panitia,
            'pegawaiList' => $pegawaiList,
            'jabatanList' => ['ketua' => 'Ketua', 'sekretaris' => 'Sekretaris', 'anggota' => 'Anggota'],
        ])->layout('layouts.app');
    }

    public function simpanSk()
    {
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $this->validate([
            'noSk' => 'nullable|string|max:100',
            'tglSk' => 'nullable|date',
        ]);

        PanitiaPph::updateOrCreate(
            ['opd_id' => $this->opdId, 'unit_kerja_id' => $this->unitKerjaId, 'status_aktif' => true],
            ['no_sk' => $this->noSk, 'tgl_sk' => $this->tglSk]
        );

        UserActivityLogger::log('ubah', 'persediaan', 'panitia-penerima-barang', 'Menyimpan SK Panitia Penerima Barang', 'PanitiaPph', $this->opdId, $this->noSk);
        session()->flash('success', 'SK Panitia berhasil disimpan.');
    }

    public function tambahAnggota()
    {
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $this->validate([
            'pegawaiId' => 'required|exists:pegawai,id,deleted_at,NULL',
            'jabatanPanitia' => 'required|in:ketua,sekretaris,anggota',
        ]);

        $panitia = PanitiaPph::firstOrCreate(
            ['opd_id' => $this->opdId, 'unit_kerja_id' => $this->unitKerjaId, 'status_aktif' => true],
            ['no_sk' => $this->noSk, 'tgl_sk' => $this->tglSk]
        );

        if ($panitia->anggota()->where('pegawai_id', $this->pegawaiId)->exists()) {
            $this->addError('pegawaiId', 'Pegawai ini sudah ada di daftar anggota panitia.');
            return;
        }

        if ($this->jabatanPanitia === 'ketua' && $panitia->anggota()->where('jabatan_panitia', 'ketua')->exists()) {
            $this->addError('pegawaiId', 'Panitia ini sudah punya Ketua. Hapus dulu Ketua lama kalau mau ganti.');
            return;
        }

        $urutan = $panitia->anggota()->max('no_urut') + 1;

        PanitiaPphAnggota::create([
            'panitia_pph_id' => $panitia->id,
            'pegawai_id' => $this->pegawaiId,
            'jabatan_panitia' => $this->jabatanPanitia,
            'no_urut' => $urutan,
        ]);

        UserActivityLogger::log('tambah', 'persediaan', 'panitia-penerima-barang', 'Menambah anggota Panitia Penerima Barang', 'PanitiaPphAnggota', $panitia->id, null);
        session()->flash('success', 'Anggota berhasil ditambahkan.');
        $this->pegawaiId = null;
        $this->jabatanPanitia = 'anggota';
    }

    public function hapusAnggota($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $anggota = PanitiaPphAnggota::whereHas('panitia', function ($q) {
            $q->where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId);
        })->find($id);

        if (! $anggota) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $anggota->delete();
        UserActivityLogger::log('hapus', 'persediaan', 'panitia-penerima-barang', 'Menghapus anggota Panitia Penerima Barang', 'PanitiaPphAnggota', $id, null);
        session()->flash('success', 'Anggota berhasil dihapus.');
    }
}
