<?php

namespace App\Livewire\Shared\PilihPegawaiOpd;

use App\Models\Opd;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Services\ApisimakSyncService;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Komponen reusable "Pilih OPD/UPT lalu pilih Pegawai" (FSD §1.3a) --
 * PENGGANTI TOTAL dari Cari via NIP di form Tambah Pengguna, sesuai
 * keputusan user 2026-08-07 ("Ganti total ke pilih OPD/UPT saja"). Alur:
 * pilih OPD -> kalau OPD ini punya UPT, wajib tentukan "pegawai OPD
 * langsung" atau "pegawai 1 UPT tertentu" -> muat daftar pegawai dari
 * apisimak (server cuma bisa filter per-OPD, lihat catatan di muatPegawai())
 * -> admin klik pilih dari daftar (bukan ketik NIP) -> pancarkan event
 * `pegawai-dipilih` ke komponen induk, sama seperti CariPegawaiNip supaya
 * form induk tidak perlu berubah.
 *
 * Dikunci otomatis ke OPD/UPT sendiri utk user scoped (Operator dkk) —
 * dipakai `Persediaan\DataPegawai\Index` (2026-08-08) supaya Operator gak
 * bisa pilih OPD lain sembarangan (ATURAN KERAS isolasi §1). Super
 * Admin/Admin tetap bebas pilih OPD apa pun spt sebelumnya (dipakai jg di
 * `Administrator\Pengguna`/`Pegawai\Index` yg memang cuma diakses mereka).
 */
class Index extends Component
{
    public $opdId = '';

    public bool $pakaiUpt = false;

    public $unitKerjaId = '';

    public string $nip = '';

    public bool $sudahDimuat = false;

    public ?array $daftarPegawai = null;

    public string $cariNama = '';

    public ?string $pesanError = null;

    public bool $terkunci = false;

    /** $awalOpdId/$awalUnitKerjaId: induk boleh mengisi OPD/UPT yang sedang dibuka; $kunci: tidak bisa diganti. */
    public function mount($awalOpdId = null, $awalUnitKerjaId = null, bool $kunci = false): void
    {
        $user = auth()->user();

        if ($awalOpdId) {
            $this->opdId = $awalOpdId;
            $this->pakaiUpt = (bool) $awalUnitKerjaId;
            $this->unitKerjaId = $awalUnitKerjaId ?: '';
            $this->terkunci = $kunci;
        }

        if ($user && ! $user->isSuperAdmin() && ! $user->isAdmin()) {
            $this->terkunci = true;
            $this->opdId = $user->pegawai?->opd_id;
            $unitKerjaId = $user->unitKerjaScopeId();

            if ($unitKerjaId) {
                $this->pakaiUpt = true;
                $this->unitKerjaId = $unitKerjaId;
            }
        }
    }

    public function updatedOpdId(): void
    {
        $this->pakaiUpt = false;
        $this->unitKerjaId = '';
        $this->resetDaftar();
    }

    public function updatedPakaiUpt(): void
    {
        $this->unitKerjaId = '';
        $this->resetDaftar();
    }

    public function updatedUnitKerjaId(): void
    {
        $this->resetDaftar();
    }

    public function getUnitKerjaListProperty(): Collection
    {
        if (! $this->opdId) {
            return collect();
        }

        return UnitKerja::where('opd_id', $this->opdId)->where('status_aktif', true)->orderBy('nama')->get();
    }

    /**
     * apisimak DIRENCANAKAN menambahkan filter server-side utk UPT lewat
     * parameter `id_upt` (ID unik per-unit, BUKAN `kode` -- `kode` UPT
     * ternyata level per-kecamatan/induk, 1 kode dipakai ratusan unit
     * sekaligus, terbukti lewat data produksi). ⚠️ **Dites ulang langsung
     * ke server 2026-08-07 setelah dikabarkan "sudah diperbaiki": BELUM
     * aktif** -- respons `sync/opd-upt` belum punya field `id_upt` sama
     * sekali, dan parameter `id_upt` di endpoint pegawai diabaikan begitu
     * saja (balas dataset penuh tak tersaring, bukan error). Kemungkinan
     * belum di-deploy ke server produksi.
     *
     * Supaya tetap benar SEKARANG (belum live) MAUPUN NANTI (begitu live),
     * dipakai 2 lapis: (1) `id_upt` tetap dikirim ke server kalau
     * `unit_kerja.id_upt` sudah terisi (forward-compatible, tidak
     * mengganggu apa pun selama diabaikan server); (2) filter cadangan di
     * sisi klien TETAP selalu dijalankan pakai `is_upt`+`opd_apisimak_id`
     * (pola lama) -- idempoten, tidak masalah kalau server-nya nanti juga
     * ikut menyaring (double-filter hasil yg sudah benar ya tetap benar).
     * Mode "OPD langsung": exclude semua `is_upt=true`. Mode "1 UPT
     * tertentu": keep `is_upt=true` DAN `opd_apisimak_id` cocok
     * `unit_kerja.apisimak_id`-nya.
     */
    public function muatPegawai(ApisimakSyncService $service): void
    {
        $this->kunciUlangJikaPerlu();

        $this->pesanError = null;
        $this->resetDaftar();

        $this->validate([
            'opdId' => 'required|exists:opd,id',
            'unitKerjaId' => $this->pakaiUpt ? 'required|exists:unit_kerja,id' : 'nullable',
        ], [], ['opdId' => 'OPD', 'unitKerjaId' => 'UPT']);

        $opd = Opd::findOrFail($this->opdId);

        if (! $opd->kode) {
            $this->pesanError = 'OPD ini belum punya kode (belum tersinkron) -- tidak bisa memuat pegawai.';
            return;
        }

        $unitKerja = null;
        if ($this->pakaiUpt && $this->unitKerjaId) {
            $unitKerja = UnitKerja::findOrFail($this->unitKerjaId);
            if (! $unitKerja->id_upt && ! $unitKerja->apisimak_id) {
                $this->pesanError = 'UPT ini belum tersinkron dari apisimak -- tidak bisa memetakan pegawainya.';
                return;
            }
        }

        try {
            $data = $service->daftarPegawaiByEntitas($opd->kode, $unitKerja?->id_upt, $this->nip ?: null);
        } catch (\Throwable $e) {
            $this->pesanError = 'Gagal memuat pegawai dari apisimak: ' . $e->getMessage();
            return;
        }

        $data = array_values(array_filter($data, function ($row) use ($unitKerja) {
            $isUpt = (bool) ($row['is_upt'] ?? false);

            if ($unitKerja) {
                return $isUpt && ($row['opd_apisimak_id'] ?? null) === $unitKerja->apisimak_id;
            }

            return ! $isUpt;
        }));

        $this->daftarPegawai = $data;
        $this->sudahDimuat = true;
    }

    public function getDaftarTersaringProperty(): array
    {
        if (! $this->daftarPegawai) {
            return [];
        }

        if ($this->cariNama === '') {
            return $this->daftarPegawai;
        }

        $kata = mb_strtolower($this->cariNama);

        return array_values(array_filter($this->daftarPegawai, function ($row) use ($kata) {
            $nama = mb_strtolower($row['nama_lengkap'] ?? $row['nama'] ?? '');
            $nip = mb_strtolower($row['nip'] ?? '');

            return str_contains($nama, $kata) || str_contains($nip, $kata);
        }));
    }

    public function pilihPegawai(string $nip): void
    {
        $this->kunciUlangJikaPerlu();

        $row = collect($this->daftarPegawai)->firstWhere('nip', $nip);

        if (! $row) {
            return;
        }

        $opdId = (int) $this->opdId;
        $unitKerjaId = ($this->pakaiUpt && $this->unitKerjaId) ? (int) $this->unitKerjaId : null;

        $pegawai = Pegawai::withTrashed()->firstOrNew(['nip' => $row['nip']]);
        $pegawai->deleted_at = null;
        $pegawai->fill([
                'nama' => $row['nama_lengkap'] ?? $row['nama'] ?? '-',
                'jenis_kelamin' => $row['jenis_kelamin'] ?? null,
                'jabatan' => $row['jabatan'] ?? null,
                'pangkat' => $row['pangkat'] ?? null,
                'golongan' => $row['golongan'] ?? null,
                'opd_id' => $opdId,
                'unit_kerja_id' => $unitKerjaId,
                'status_aktif' => true,
                'simpeg_id' => $row['simpeg_id'] ?? null,
                'sumber_data' => 'simpeg',
                'synced_at' => now(),
        ])->save();

        // Sengaja TIDAK di-reset di sini: induk baru mengganti pemilih ini di
        // request berikutnya, jadi reset bikin form sempat berkedip kosong.
        // Induk selalu membuang/me-mount ulang komponen ini setelah memilih.
        $this->dispatch('pegawai-dipilih', pegawaiId: $pegawai->id, nama: $pegawai->nama);
    }

    public function batal(): void
    {
        $this->reset(['opdId', 'pakaiUpt', 'unitKerjaId', 'nip', 'sudahDimuat', 'daftarPegawai', 'cariNama', 'pesanError']);
        $this->kunciUlangJikaPerlu();
    }

    private function resetDaftar(): void
    {
        $this->sudahDimuat = false;
        $this->daftarPegawai = null;
        $this->cariNama = '';
    }

    /**
     * Guard anti-manipulasi (pola sama spt Data Pejabat v3.8) -- properti
     * publik Livewire tetap bisa "dipalsukan" lewat request manual, jadi
     * paksa kunci ulang dari scope user di TIAP method yg baca `opdId`/
     * `unitKerjaId`, bukan cuma percaya `$this->terkunci` yg diset sekali
     * pas mount().
     */
    private function kunciUlangJikaPerlu(): void
    {
        $user = auth()->user();

        if (! $user || $user->isSuperAdmin() || $user->isAdmin()) {
            return;
        }

        $this->terkunci = true;
        $this->opdId = $user->pegawai?->opd_id;
        $unitKerjaId = $user->unitKerjaScopeId();

        if ($unitKerjaId) {
            $this->pakaiUpt = true;
            $this->unitKerjaId = $unitKerjaId;
        } else {
            $this->pakaiUpt = false;
            $this->unitKerjaId = '';
        }
    }

    public function render()
    {
        return view('livewire.shared.pilih-pegawai-opd.index', [
            // Hanya OPD hasil sinkron apisimak -- OPD buatan seeder (kode "PPKAD")
            // tidak dikenal apisimak sehingga daftar pegawainya selalu kosong.
            // OPD milik user terkunci tetap ikut supaya namanya tetap tampil.
            'opds' => Opd::where('status_aktif', true)
                ->where(fn ($q) => $q->whereNotNull('apisimak_id')->orWhere('id', (int) $this->opdId))
                ->orderBy('nama')->get(),
        ]);
    }
}
