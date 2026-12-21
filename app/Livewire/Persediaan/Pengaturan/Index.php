<?php

namespace App\Livewire\Persediaan\Pengaturan;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\FormatNomor;
use App\Models\KopSurat;
use App\Models\Opd;
use App\Models\UnitKerja;
use App\Services\KopSuratService;
use App\Services\UserActivityLogger;
use App\Support\NomorDokumen;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/**
 * "Pengaturan Aplikasi" (Persediaan > Konfigurasi, 2026-08-16) -- BEDA dari
 * `Administrator\Pengaturan\Index` (route `admin.pengaturan.index`, itu
 * Periode Stok Opname). Ini murni koreksi No. Telepon/Alamat OPD sendiri --
 * `Administrator\Opd\Index` sudah dikunci read-only total (data OPD wajib
 * dari sinkronisasi apisimak), tapi apisimak belum tentu isi kontak lengkap,
 * jadi OPD tetap butuh 1 tempat utk melengkapinya demi kebutuhan cetak
 * laporan (BAP dst yg butuh kop surat).
 *
 * ATURAN KERAS isolasi OPD-vs-UPT (CLAUDE.md §"Data OPD-level yg BUKAN
 * wewenang UPT"): Alamat/Telepon itu atribut OPD, BUKAN UPT -- user
 * UPT-scoped diblok TOTAL (bukan cuma disembunyikan), sama pola dgn
 * `StrukturAnggaran` level 5 / `PejabatOpd` historis. OPD-scoped otomatis
 * terkunci ke OPD miliknya sendiri (gak ada picker). Super Admin/Admin
 * bebas pilih OPD mana pun lewat `<x-searchable-select>`.
 *
 * KOP SURAT (2026-12-21) berbeda: milik OPD ATAU UPT masing-masing, jadi user
 * UPT boleh mengunggah kop UPT-nya sendiri.
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use ChecksMenuAction;
    use WithFileUploads;

    public $opdId;
    public $unitKerjaId;
    public $fileKop;

    // Format nomor dokumen milik OPD/UPT yang sama dengan kop surat.
    public array $formatNomor = [];
    public $urutPesanan;
    public $urutTugas;
    public $telepon;
    public $alamat;

    public bool $terkunciUpt = false;

    public function mount(): void
    {
        $user = auth()->user();

        if ($user->unitKerjaScopeId()) {
            $this->terkunciUpt = true;
            $this->muatNomor();

            return;
        }

        $this->pakaiOpdAktif();
        if ($this->opdId) {
            $this->muatDariOpd();
            $this->muatNomor();
        }

        $opdScope = $user->opdScopeId();
        if ($opdScope) {
            $this->opdId = $opdScope;
            $this->muatDariOpd();
        }
        $this->muatNomor();
    }

    public function updatedOpdId(): void
    {
        $this->unitKerjaId = null;
        $this->resetErrorBag();
        $this->muatDariOpd();
        $this->muatNomor();
    }

    private function muatDariOpd(): void
    {
        $opd = $this->opdId ? Opd::find($this->opdId) : null;
        $this->telepon = $opd?->telepon;
        $this->alamat = $opd?->alamat;
    }

    public function simpan(): void
    {
        if ($this->terkunciUpt) {
            session()->flash('error', 'Data Alamat/Telepon adalah atribut level OPD, bukan wewenang UPT.');

            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $user = auth()->user();
        $opdScope = $user->opdScopeId();
        if ($opdScope) {
            // Non-super-admin/non-admin tidak bisa ubah OPD lain -- kunci ke scope-nya sendiri.
            $this->opdId = $opdScope;
        }

        $this->validate([
            'opdId' => 'required|exists:opd,id',
            'telepon' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        $opd = Opd::findOrFail($this->opdId);
        $opd->update([
            'telepon' => $this->telepon,
            'alamat' => $this->alamat,
        ]);

        UserActivityLogger::log(
            'ubah', 'persediaan', 'pengaturan',
            "Mengubah kontak OPD: {$opd->nama}",
            'Opd', $opd->id, $opd->nama,
        );

        session()->flash('success', 'Data kontak OPD berhasil disimpan.');
    }

    public function pilihUnitKerja(?int $id): void
    {
        $this->unitKerjaId = $id;
        $this->resetErrorBag();
        $this->muatNomor();
    }

    /**
     * OPD & UPT pemilik kop yang sedang dikelola, ditentukan dari scope akun
     * (bukan dari properti yang bisa dimanipulasi client).
     *
     * @return array{0:int,1:?int}|null
     */
    private function sasaranKop(): ?array
    {
        $user = auth()->user();
        if ($unitKerjaId = $user->unitKerjaScopeId()) {
            return [$user->pegawai->opd_id, $unitKerjaId];
        }
        if ($opdId = $user->opdScopeId()) {
            return [$opdId, null];
        }
        if (! ($user->isSuperAdmin() || $user->isAdmin()) || ! $this->opdId || ! Opd::whereKey($this->opdId)->exists()) {
            return null;
        }
        $unitKerjaId = $this->unitKerjaId
            ? UnitKerja::where('opd_id', $this->opdId)->whereKey($this->unitKerjaId)->value('id')
            : null;

        return [(int) $this->opdId, $unitKerjaId];
    }

    public function updatedUnitKerjaId(): void
    {
        $this->muatNomor();
    }

    private function muatNomor(): void
    {
        $this->formatNomor = [];
        $this->urutPesanan = $this->urutTugas = null;
        if (! ($sasaran = $this->sasaranKop())) {
            return;
        }

        $this->formatNomor = NomorDokumen::format(...$sasaran);
        $this->urutPesanan = NomorDokumen::urutPesananBerikut($sasaran[0], $sasaran[1], date('Y'));
        $this->urutTugas = NomorDokumen::urutTugasBerikut($sasaran[0], $sasaran[1], date('Y'));
    }

    public function simpanNomor(): void
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah') || ! ($sasaran = $this->sasaranKop())) {
            return;
        }

        $aturan = ['urutPesanan' => 'required|integer|min:1|max:999999', 'urutTugas' => 'required|integer|min:1|max:999999'];
        $nama = ['urutPesanan' => 'Nomor urut pesanan', 'urutTugas' => 'Nomor urut surat tugas'];
        foreach (NomorDokumen::DOKUMEN as $tahap => [$judul]) {
            // Wajib {N} dan {Y}; tidak boleh ada {..} lain.
            $aturan["formatNomor.$tahap"] = ['required', 'string', 'max:100', 'regex:/\{N\}/', 'regex:/\{Y\}/', 'not_regex:/\{(?![NMY]\})/'];
            $nama["formatNomor.$tahap"] = "Format $judul";
        }
        $this->validate($aturan, [
            'formatNomor.*.regex' => ':attribute wajib memuat {N} dan {Y}.',
            'formatNomor.*.not_regex' => ':attribute hanya mengenal {N}, {M}, dan {Y}.',
        ], $nama);

        FormatNomor::updateOrCreate(
            ['opd_id' => $sasaran[0], 'unit_kerja_id' => $sasaran[1]],
            [
                'format' => array_intersect_key($this->formatNomor, NomorDokumen::DOKUMEN),
                'urut_pesanan' => $this->urutPesanan,
                'urut_tugas' => $this->urutTugas,
                'tahun_urut' => date('Y'),
            ],
        );
        $this->muatNomor();
        $this->catatKop('Mengatur format nomor', $sasaran);
        session()->flash('success', 'Format nomor disimpan.');
    }

    /** Isi kembali format bawaan (belum tersimpan sampai tombol Simpan ditekan). */
    public function formatBawaan(): void
    {
        $this->formatNomor = array_map(fn ($d) => $d[1], NomorDokumen::DOKUMEN);
        $this->resetErrorBag();
    }

    public function updatedFileKop(KopSuratService $service): void
    {
        $this->resetErrorBag('fileKop');
        if ($this->tolakJikaTidakBoleh('boleh_ubah') || ! ($sasaran = $this->sasaranKop())) {
            $this->fileKop = null;

            return;
        }

        $this->validate(
            ['fileKop' => 'required|file|extensions:docx|max:2048'],
            ['fileKop.extensions' => 'File kop harus berupa Word (.docx).', 'fileKop.max' => 'Ukuran file kop maksimal 2 MB.'],
        );

        try {
            $service->simpan($sasaran[0], $sasaran[1], $this->fileKop->getRealPath(), $this->fileKop->getClientOriginalName());
        } catch (RuntimeException $e) {
            $this->addError('fileKop', $e->getMessage());

            return;
        } finally {
            $this->fileKop = null;
        }

        $this->catatKop('Mengunggah', $sasaran);
        session()->flash('success', 'Kop surat berhasil disimpan.');
    }

    public function hapusKop(KopSuratService $service): void
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah') || ! ($sasaran = $this->sasaranKop())) {
            return;
        }
        if ($kop = KopSurat::untuk(...$sasaran)) {
            $service->hapus($kop);
            $this->catatKop('Menghapus', $sasaran);
            session()->flash('success', 'Kop surat dihapus.');
        }
    }

    public function unduhKop()
    {
        $kop = ($sasaran = $this->sasaranKop()) ? KopSurat::untuk(...$sasaran) : null;
        abort_unless($kop, 404);

        return Storage::disk('dokumen_internal')->download($kop->path_word, $kop->nama_file);
    }

    private function catatKop(string $aksi, array $sasaran): void
    {
        $nama = $sasaran[1] ? UnitKerja::find($sasaran[1])?->nama : Opd::find($sasaran[0])?->nama;
        $objek = str_contains($aksi, 'nomor') ? 'dokumen' : 'kop surat';
        UserActivityLogger::log('ubah', 'persediaan', 'pengaturan', "{$aksi} {$objek}: {$nama}", 'Opd', $sasaran[0], $nama);
    }

    public function render()
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();

        $sasaran = $this->sasaranKop();
        $kop = $sasaran ? KopSurat::untuk(...$sasaran) : null;
        $unitKerjaList = $istimewa && $this->opdId ? UnitKerja::where('opd_id', $this->opdId)->orderBy('nama')->get() : collect();

        return view('livewire.persediaan.pengaturan.index', [
            'sasaran' => $sasaran,
            'kop' => $kop,
            'kopPratinjau' => KopSuratService::dataUri($kop),
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaList->firstWhere('id', $this->unitKerjaId),
            'namaPemilikKop' => $sasaran ? ($sasaran[1] ? UnitKerja::find($sasaran[1])?->nama : Opd::find($sasaran[0])?->nama) : null,
            'istimewa' => $istimewa,
            'opd' => $this->opdId ? Opd::find($this->opdId) : null,
            'opds' => $istimewa ? Opd::where('status_aktif', true)->orderBy('nama')->get() : collect(),
        ])->layout('layouts.app');
    }
}
