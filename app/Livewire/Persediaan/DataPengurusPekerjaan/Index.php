<?php

namespace App\Livewire\Persediaan\DataPengurusPekerjaan;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Models\DataPengurusPekerjaan;
use App\Models\Level;
use App\Models\Opd;
use App\Models\Pegawai;
use App\Models\Pengguna;
use App\Models\RencanaAnggaran;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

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
 * Pegawai untuk semua jabatan (termasuk PPTK) harus dari OPD/UPT itu sendiri
 * (keputusan user 2026-12-21).
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use ChecksMenuAction;

    public $opdId = null;

    public $unitKerjaId = null;

    public $isModalOpen = false;
    public $jabatanDipilih;
    public $pegawaiId;
    public $namaJabatan = '';
    public $noSk = '';
    public $tglSk = '';

    /** Baris PPTK yang sedang diganti; null = menambah PPTK baru. */
    #[Locked]
    public $gantiId = null;

    /** Baris PPTK yang hanya diubah nama jabatannya. */
    #[Locked]
    public $ubahId = null;

    /** Form "tambah pegawai via NIP" di modal PPTK (terkunci ke OPD/UPT yang dibuka). */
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
        $daftarPptk = collect();
        $akunPptk = collect();
        $pegangRka = collect();

        // Semua jabatan, termasuk PPTK: hanya pegawai OPD/UPT itu sendiri.
        if ($opd) {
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
            $daftarPptk = DataPengurusPekerjaan::daftarPptk($opd->id, $this->unitKerjaId);
            $akunPptk = Pengguna::with('level')->whereIn('pegawai_id', $daftarPptk->pluck('pegawai_id'))->get()->keyBy('pegawai_id');
            // Sub kegiatan per PPTK: tahun aktif (ditampilkan) dan tahun sesudahnya (ikut mengunci).
            $pegangRka = $this->rkaTahunAktifKeAtas()->whereNotNull('pptk_id')
                ->get(['pptk_id', 'sub_kegiatan_id', 'tahun_anggaran'])->groupBy('pptk_id')
                ->map(fn ($r) => $r->where('tahun_anggaran', DataPengurusPekerjaan::tahunAktif())->unique('sub_kegiatan_id')->count());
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
            'daftarPptk' => $daftarPptk,
            'akunPptk' => $akunPptk,
            'pegangRka' => $pegangRka,
            'jabatanBawaan' => $opd ? collect(array_keys(DataPengurusPekerjaan::JABATAN))->mapWithKeys(fn ($k) => [$k => $this->jabatanBawaan($k)]) : collect(),
            'tahunAktif' => DataPengurusPekerjaan::tahunAktif(),
            'namaDiganti' => $this->gantiId ? DataPengurusPekerjaan::find($this->gantiId)?->pegawai?->nama : null,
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

        // PPTK boleh banyak: selalu menambah. Jabatan lain: mengganti yang ada.
        $existing = $jabatan === 'ppk' ? null : DataPengurusPekerjaan::where('opd_id', $this->opdId)
            ->where('unit_kerja_id', $this->unitKerjaId)
            ->where('jabatan', $jabatan)
            ->first();

        $this->gantiId = null;
        $this->ubahId = null;
        $this->jabatanDipilih = $jabatan;
        $this->pegawaiId = $existing?->pegawai_id;
        $this->namaJabatan = $existing?->nama_jabatan ?? '';
        $this->noSk = $existing?->no_sk ?? '';
        $this->tglSk = $existing?->tgl_sk ? substr((string) $existing->tgl_sk, 0, 10) : '';
        if (! $this->namaJabatan) {
            $this->namaJabatan = $this->jabatanBawaan($jabatan);
        }
        $this->tampilkanCariBaru = false;
        $this->isModalOpen = true;
    }

    public function bukaGanti($id): void
    {
        $this->kunciScope();
        $baris = $this->barisPptk($id);
        if (! $baris) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->resetValidation();
        $this->gantiId = $baris->id;
        $this->ubahId = null;
        $this->jabatanDipilih = 'ppk';
        $this->pegawaiId = null;
        $this->namaJabatan = $this->jabatanBawaan('ppk');
        $this->tampilkanCariBaru = false;
        $this->isModalOpen = true;
    }

    public function bukaUbahJabatan($id): void
    {
        $this->kunciScope();
        $baris = $this->barisPptk($id);
        if (! $baris) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->resetValidation();
        $this->gantiId = null;
        $this->ubahId = $baris->id;
        $this->jabatanDipilih = 'ppk';
        $this->pegawaiId = $baris->pegawai_id;
        $this->namaJabatan = $baris->nama_jabatan ?: $this->jabatanBawaan('ppk');
        $this->tampilkanCariBaru = false;
        $this->isModalOpen = true;
    }

    private function barisPptk($id): ?DataPengurusPekerjaan
    {
        return DataPengurusPekerjaan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('jabatan', 'ppk')->find($id);
    }

    private function jabatanBawaan(string $jabatan): string
    {
        $unit = $this->unitKerjaId ? UnitKerja::find($this->unitKerjaId) : Opd::find($this->opdId);

        return $unit ? DataPengurusPekerjaan::jabatanBawaan($jabatan, $unit->nama, (bool) $this->unitKerjaId) : '';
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

        $this->kunciScope();
        if (! $this->opdId || ! array_key_exists($this->jabatanDipilih, DataPengurusPekerjaan::JABATAN)) {
            $this->closeModal();
            return;
        }

        $this->validate([
            'pegawaiId' => 'required|exists:pegawai,id,deleted_at,NULL',
            'namaJabatan' => 'nullable|string|max:200',
            'noSk' => 'nullable|string|max:100',
            'tglSk' => 'nullable|date',
        ]);

        $milikUnit = Pegawai::where('opd_id', $this->opdId)
            ->when($this->unitKerjaId, fn ($q) => $q->where('unit_kerja_id', $this->unitKerjaId), fn ($q) => $q->whereNull('unit_kerja_id'))
            ->whereKey($this->pegawaiId)->exists();
        if (! $this->ubahId && ! $milikUnit) {
            $this->addError('pegawaiId', 'Pegawai harus dari OPD/UPT ini.');
            return;
        }

        $kunci = ['opd_id' => $this->opdId, 'unit_kerja_id' => $this->unitKerjaId, 'jabatan' => $this->jabatanDipilih];
        if ($this->jabatanDipilih === 'ppk' && $this->ubahId) {
            $this->barisPptk($this->ubahId)?->update(['nama_jabatan' => trim((string) $this->namaJabatan) ?: null]);
            UserActivityLogger::log('ubah', 'persediaan', 'data-pengurus-pekerjaan', 'Mengubah nama jabatan PPTK', 'DataPengurusPekerjaan', $this->opdId, null);
            session()->flash('success', 'Nama jabatan PPTK disimpan.');
            $this->closeModal();
            return;
        }

        if ($this->jabatanDipilih === 'ppk' && $this->gantiId) {
            $this->gantiPptk($kunci);
            return;
        }

        if ($this->jabatanDipilih === 'ppk') {
            // Menambah PPTK tidak mengubah penugasan RKA mana pun.
            $this->tambahBarisPptk($kunci);
        } else {
            DataPengurusPekerjaan::updateOrCreate($kunci, ['pegawai_id' => $this->pegawaiId, 'nama_jabatan' => trim((string) $this->namaJabatan) ?: null, 'no_sk' => trim((string) $this->noSk) ?: null, 'tgl_sk' => $this->tglSk ?: null, 'dibuat_oleh' => auth()->id()]);
        }

        UserActivityLogger::log('ubah', 'persediaan', 'data-pengurus-pekerjaan', "Menetapkan " . DataPengurusPekerjaan::JABATAN[$this->jabatanDipilih], 'DataPengurusPekerjaan', $this->opdId, null);
        session()->flash('success', 'Data Pengurus Pekerjaan berhasil disimpan.');
        $this->closeModal();
    }

    private function kunciScope(): void
    {
        $user = auth()->user();
        if (! $user->isSuperAdmin() && ! $user->isAdmin()) {
            $this->opdId = $user->pegawai?->opd_id;
            $this->unitKerjaId = $user->unitKerjaScopeId();
        }
    }

    /** RKA OPD/UPT ini pada tahun aktif dan sesudahnya; tahun lalu adalah riwayat. */
    private function rkaTahunAktifKeAtas(): \Illuminate\Database\Eloquent\Builder
    {
        return RencanaAnggaran::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)
            ->where('tahun_anggaran', '>=', DataPengurusPekerjaan::tahunAktif());
    }

    private function tambahBarisPptk(array $kunci): void
    {
        DataPengurusPekerjaan::firstOrCreate(
            $kunci + ['pegawai_id' => $this->pegawaiId],
            ['nama_jabatan' => trim((string) $this->namaJabatan) ?: null, 'dibuat_oleh' => auth()->id()],
        );
    }

    /** Tugas RKA tahun aktif pindah ke pengganti; RKA tahun lain tetap. */
    private function gantiPptk(array $kunci): void
    {
        $lama = $this->barisPptk($this->gantiId);
        if (! $lama) {
            session()->flash('error', 'Data tidak ditemukan.');
            $this->closeModal();
            return;
        }
        if ((int) $lama->pegawai_id === (int) $this->pegawaiId) {
            $this->addError('pegawaiId', 'Pilih pegawai lain sebagai pengganti.');
            return;
        }

        $namaLama = $lama->pegawai?->nama;
        $namaBaru = Pegawai::find($this->pegawaiId)?->nama;

        $tahun = DataPengurusPekerjaan::tahunAktif();
        $masihPegang = false;

        DB::transaction(function () use ($lama, $kunci, $tahun, &$masihPegang) {
            $this->tambahBarisPptk($kunci);
            // Order yang sudah dibuat tetap mencatat PPTK lama.
            $this->rkaTahunAktifKeAtas()->where('tahun_anggaran', $tahun)
                ->where('pptk_id', $lama->pegawai_id)->update(['pptk_id' => $this->pegawaiId]);
            // Masih memegang RKA tahun sesudahnya: tetap di daftar.
            $masihPegang = $this->rkaTahunAktifKeAtas()->where('pptk_id', $lama->pegawai_id)->exists();
            if (! $masihPegang) {
                $lama->delete();
            }
        });

        UserActivityLogger::log('ubah', 'persediaan', 'data-pengurus-pekerjaan', "Mengganti PPTK {$namaLama} dengan {$namaBaru} tahun {$tahun}", 'DataPengurusPekerjaan', $this->opdId, null);
        session()->flash('success', "RKA {$tahun}: PPTK {$namaLama} diganti {$namaBaru}." . ($masihPegang ? " {$namaLama} tetap di daftar karena masih memegang RKA tahun berikutnya." : ''));
        $this->closeModal();
    }

    public function hapusPptk($id): void
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }
        $this->kunciScope();
        $baris = $this->barisPptk($id);
        if (! $baris) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        if ($this->rkaTahunAktifKeAtas()->where('pptk_id', $baris->pegawai_id)->exists()) {
            session()->flash('error', 'PPTK ini masih memegang RKA, jadi tidak bisa dikeluarkan. Pakai tombol "Ganti".');
            return;
        }

        $baris->delete();

        UserActivityLogger::log('hapus', 'persediaan', 'data-pengurus-pekerjaan', "Mengeluarkan PPTK {$baris->pegawai?->nama}", 'DataPengurusPekerjaan', $this->opdId, null);
        session()->flash('success', 'PPTK dikeluarkan dari daftar.');
    }

    /** Akun login level PPTK: username & password awal = NIP, wajib ganti saat login pertama. */
    public function buatAkun($id): void
    {
        if ($this->tolakJikaTidakBoleh('boleh_tambah')) {
            return;
        }
        $this->kunciScope();
        $baris = DataPengurusPekerjaan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('jabatan', 'ppk')->find($id);
        $pegawai = $baris?->pegawai;
        $level = Level::where('nama', 'PPTK')->first();

        $alasan = match (true) {
            ! $pegawai => 'Data tidak ditemukan.',
            ! $level => 'Level PPTK belum ada.',
            ! $pegawai->nip => 'Pegawai ini tidak punya NIP, akun tidak bisa dibuat otomatis.',
            Pengguna::where('pegawai_id', $pegawai->id)->exists() => 'Pegawai ini sudah punya akun.',
            Pengguna::where('username', $pegawai->nip)->exists() => 'Username (NIP) ini sudah dipakai akun lain.',
            default => null,
        };
        if ($alasan) {
            session()->flash('error', $alasan);
            return;
        }

        $akun = Pengguna::create([
            'pegawai_id' => $pegawai->id,
            'level_id' => $level->id,
            'username' => $pegawai->nip,
            'password' => $pegawai->nip, // di-hash oleh cast model
            'status_aktif' => true,
            'wajib_ganti_kredensial' => true,
        ]);

        UserActivityLogger::log('tambah', 'persediaan', 'data-pengurus-pekerjaan', "Membuat akun PPTK: {$akun->username}", 'Pengguna', $akun->id, $akun->username);
        session()->flash('success', "Akun PPTK dibuat. Username dan password awal: {$akun->username}");
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->jabatanDipilih = null;
        $this->pegawaiId = null;
        $this->namaJabatan = '';
        $this->noSk = '';
        $this->tglSk = '';
        $this->gantiId = null;
        $this->ubahId = null;
        $this->tampilkanCariBaru = false;
        $this->resetValidation();
    }
}
