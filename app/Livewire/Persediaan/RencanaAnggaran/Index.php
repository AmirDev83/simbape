<?php

namespace App\Livewire\Persediaan\RencanaAnggaran;

use App\Exports\RencanaAnggaranExport;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Barang;
use App\Models\DataPengurusPekerjaan;
use App\Models\KodeAnggaran;
use App\Models\Opd;
use App\Models\RencanaAnggaran;
use App\Models\RencanaAnggaranDetail;
use App\Models\SubKegiatanAnggaran;
use App\Models\SumberDana;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * RKA (Rencana Kebutuhan Anggaran) -- header (`rencana_anggaran`) + detail
 * per barang (`rencana_anggaran_detail`, pola invoice), lihat FSD §9
 * v3.31-v3.37.
 *
 * PPTK (kolom `pptk_id`, nama kolom SENGAJA tidak di-rename walau
 * sumbernya jabatan "PPK") TIDAK dipilih manual di form -- diambil
 * OTOMATIS dari `data_pengurus_pekerjaan` (`jabatan='ppk'`) milik OPD/UPT
 * yg sedang dibuka. Kalau belum ada PPK yg ditetapkan, simpan ditolak.
 *
 * `total_rincian` header SELALU dihitung ulang dari SUM(subtotal) baris
 * detail setiap kali detail berubah -- TIDAK PERNAH diketik manual, dan
 * TIDAK BOLEH melebihi `pagu_anggaran` (diisi manual, batas resmi dari
 * DPA/SIPD) -- ditolak di `tambahDetail()` kalau bakal melebihi.
 *
 * `status` HANYA "draft" (bisa diedit/tambah-hapus detail) vs "bukan
 * draft" (terkunci) -- RKA SENGAJA TIDAK PUNYA aksi ubah status manual,
 * tahap lanjutan (proses/serah terima/selesai) itu nanti diubah OLEH
 * modul Pengadaan (belum dibangun), bukan dari sini.
 *
 * Detail barang dikelola dalam modal TERPISAH dari modal header, tapi
 * TETAP di komponen & route yg SAMA (bukan halaman/route baru) -- supaya
 * gak perlu menu-gate kedua (`EnsureMenuAccess` cuma menggerbang route yg
 * terdaftar di `menu.nama_rute`; route baru tanpa entri menu = TIDAK
 * TERGERBANG sama sekali, lubang keamanan nyata kalau dipisah).
 */
class Index extends Component
{
    use ChecksMenuAction, WithFileUploads, WithPagination;

    #[Url]
    public $opdId = null;

    #[Url]
    public $unitKerjaId = null;

    #[Url]
    public $tahunAnggaran;

    #[Url]
    public $cari = '';

    public $isModalOpen = false;
    public $editId;
    public $subKegiatanId;
    public $kodeAnggaranId;
    public $sumberDanaId;
    public $paguAnggaran;
    public $noDokumen;
    public $dokumenBukti;

    public $detailModalOpen = false;
    public $detailRkaId;
    public $editDetailId;
    public $barangId;
    public $kuantitas;
    public $hargaSatuan;

    public function mount()
    {
        $this->tahunAnggaran = $this->tahunAnggaran ?: date('Y');
    }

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

    // ─── Pagination/pencarian (2026-08-10, susulan) -- reset ke halaman 1
    // tiap kali filter yg mempengaruhi hasil tabel berubah, biar gak
    // "nyangkut" di halaman 3 sementara hasil filter baru cuma py 1 halaman.
    public function updatingCari(): void
    {
        $this->resetPage();
    }

    public function updatingTahunAnggaran(): void
    {
        $this->resetPage();
    }

    public function updatingUnitKerjaId(): void
    {
        $this->resetPage();
    }

    /**
     * Filter pencarian `$cari` -- dipakai BERSAMA oleh `render()` (tabel
     * berpaginasi) & `exportExcel()` (semua baris cocok, tanpa paginasi),
     * biar hasil export SELALU sama persis dgn apa yg lagi ditampilkan di
     * tabel (2026-08-10, v3.55).
     */
    private function terapkanPencarian(Builder $query): Builder
    {
        if (! $this->cari) {
            return $query;
        }

        $cari = $this->cari;

        return $query->where(function ($q) use ($cari) {
            $q->where('no_rka', 'like', "%{$cari}%")
                ->orWhere('no_dokumen', 'like', "%{$cari}%")
                ->orWhereHas('subKegiatan', fn ($q2) => $q2->where('nama', 'like', "%{$cari}%")->orWhere('kode', 'like', "%{$cari}%"))
                ->orWhereHas('kodeAnggaran', fn ($q2) => $q2->where('nama', 'like', "%{$cari}%")->orWhere('kode', 'like', "%{$cari}%"))
                ->orWhereHas('sumberDana', fn ($q2) => $q2->where('nama', 'like', "%{$cari}%"));
        });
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
        $ppkAktif = null;
        $totalPaguAnggaran = 0;
        $totalRincianSemua = 0;
        $jumlahBarisRka = 0;
        $jumlahKegiatan = 0;

        if ($this->opdId) {
            // Query dasar (OPD/UPT/Tahun) dipakai 2 kali TERPISAH: (1) agregat
            // total/kartu statistik HARUS dari SELURUH baris tahun itu (bukan
            // cuma halaman yg lagi ditampilkan), (2) query tabel yg kena
            // filter pencarian + pagination. Dipisah biar kartu statistik gak
            // ikut menyusut pas user cuma nyari 1 baris spesifik.
            $queryDasar = fn () => RencanaAnggaran::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->where('tahun_anggaran', $this->tahunAnggaran);

            $totalPaguAnggaran = $queryDasar()->sum('pagu_anggaran');
            $totalRincianSemua = $queryDasar()->sum('total_rincian');
            $jumlahBarisRka = $queryDasar()->count();
            $jumlahKegiatan = $queryDasar()->distinct('sub_kegiatan_id')->count('sub_kegiatan_id');

            $daftar = $this->terapkanPencarian($queryDasar())
                ->withCount('detail')
                ->with(['subKegiatan', 'kodeAnggaran', 'sumberDana', 'pptk'])
                ->orderByDesc('id')
                ->paginate(10);

            $ppkAktif = DataPengurusPekerjaan::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->where('jabatan', 'ppk')
                ->with('pegawai')
                ->first();
        }

        $subKegiatanList = $this->opdId
            ? SubKegiatanAnggaran::where('opd_id', $this->opdId)->where('status_aktif', true)->orderBy('kode')->get()
                ->map(fn ($s) => tap($s, fn ($s) => $s->nama = "{$s->kode} - {$s->nama}"))
            : collect();

        $kodeAnggaranList = KodeAnggaran::where('status_aktif', true)->orderBy('kode')->get()
            ->map(fn ($k) => tap($k, fn ($k) => $k->nama = "{$k->kode} - {$k->nama}"));

        $sumberDanaList = SumberDana::where('status_aktif', true)->orderBy('nama')->get()
            ->map(fn ($s) => tap($s, fn ($s) => $s->nama = "{$s->kode} - {$s->nama}"));

        // Lookup LANGSUNG by ID (bukan dari $daftar) -- sejak $daftar jadi
        // hasil paginate+filter pencarian (v3.54), item yg lagi diedit bisa
        // aja gak ada di halaman/hasil cari yg lagi tampil.
        $itemEdit = $this->editId ? RencanaAnggaran::find($this->editId) : null;

        $detailRka = $this->detailRkaId ? RencanaAnggaran::with(['subKegiatan', 'sumberDana'])->find($this->detailRkaId) : null;
        $detailList = $detailRka
            ? RencanaAnggaranDetail::where('rencana_anggaran_id', $detailRka->id)->with('barang')->orderBy('id')->get()
            : collect();

        $barangList = Barang::where('status_aktif', true)->orderBy('nama')->get()
            ->map(fn ($b) => tap($b, fn ($b) => $b->nama = "{$b->kode} - {$b->nama}"));

        return view('livewire.persediaan.rencana-anggaran.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'daftar' => $daftar,
            'itemEdit' => $itemEdit,
            'totalPaguAnggaran' => $totalPaguAnggaran,
            'totalRincianSemua' => $totalRincianSemua,
            'jumlahBarisRka' => $jumlahBarisRka,
            'jumlahKegiatan' => $jumlahKegiatan,
            'ppkAktif' => $ppkAktif,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'subKegiatanList' => $subKegiatanList,
            'kodeAnggaranList' => $kodeAnggaranList,
            'sumberDanaList' => $sumberDanaList,
            'detailRka' => $detailRka,
            'detailList' => $detailList,
            'barangList' => $barangList,
        ])->layout('layouts.app');
    }

    // ─── Header (RKA) ───────────────────────────────────────────────────

    /**
     * Export RKA ke Excel (2026-08-10, v3.55) -- SAMA cakupan data dgn yg
     * lagi ditampilkan di tabel (OPD/UPT/Tahun aktif + filter `$cari` kalau
     * diisi), TANPA paginasi (semua baris cocok, bukan cuma 1 halaman).
     * Livewire 3 native support: return response download dari action
     * method langsung trigger unduhan browser, gak perlu event/dispatch.
     */
    public function exportExcel()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ekspor')) {
            return;
        }

        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $query = $this->terapkanPencarian(
            RencanaAnggaran::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->where('tahun_anggaran', $this->tahunAnggaran)
        )->with(['subKegiatan', 'kodeAnggaran', 'sumberDana', 'pptk'])->orderByDesc('id');

        $namaFile = "RKA_{$this->tahunAnggaran}_" . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new RencanaAnggaranExport($query), $namaFile);
    }

    public function bukaTambah()
    {
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $this->resetHeaderFields();
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $item = RencanaAnggaran::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        if ($item->status !== 'draft') {
            session()->flash('error', 'RKA ini sudah tidak berstatus Draft, tidak dapat diubah.');
            return;
        }

        $this->resetHeaderFields();
        $this->editId = $item->id;
        $this->subKegiatanId = $item->sub_kegiatan_id;
        $this->kodeAnggaranId = $item->kode_anggaran_id;
        $this->sumberDanaId = $item->sumber_dana_id;
        $this->paguAnggaran = $item->pagu_anggaran;
        $this->noDokumen = $item->no_dokumen;
        $this->isModalOpen = true;
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->editId ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $this->validate([
            'subKegiatanId' => 'required|exists:sub_kegiatan_anggaran,id',
            'kodeAnggaranId' => 'required|exists:kode_anggaran,id',
            'sumberDanaId' => 'required|exists:sumber_dana,id',
            'paguAnggaran' => 'required|numeric|min:0.01',
            'noDokumen' => 'nullable|string|max:150',
            'dokumenBukti' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $ppk = DataPengurusPekerjaan::where('opd_id', $this->opdId)
            ->where('unit_kerja_id', $this->unitKerjaId)
            ->where('jabatan', 'ppk')
            ->first();

        if (! $ppk) {
            $this->addError('subKegiatanId', 'PPK belum ditetapkan untuk OPD/UPT ini. Lengkapi dulu di menu Data Pengurus Pekerjaan.');
            return;
        }

        $data = [
            'opd_id' => $this->opdId,
            'unit_kerja_id' => $this->unitKerjaId,
            'tahun_anggaran' => $this->tahunAnggaran,
            'sub_kegiatan_id' => $this->subKegiatanId,
            'kode_anggaran_id' => $this->kodeAnggaranId,
            'sumber_dana_id' => $this->sumberDanaId,
            'pagu_anggaran' => $this->paguAnggaran,
            'pptk_id' => $ppk->pegawai_id,
            'no_dokumen' => $this->noDokumen,
        ];

        if ($this->dokumenBukti) {
            $path = $this->dokumenBukti->store("rka/{$this->tahunAnggaran}/{$this->opdId}", 'dokumen_internal');
            $data['path_dokumen'] = $path;
            // Nama file di disk SELALU hash acak (bukan nama asli) -- simpan
            // nama asli TERPISAH biar bisa ditampilkan ke operator di baris
            // "Dokumen saat ini:" (2026-08-10, susulan).
            $data['nama_dokumen'] = $this->dokumenBukti->getClientOriginalName();
            $data['hash_dokumen'] = hash_file('sha256', $this->dokumenBukti->getRealPath());
        }

        $rkaBaru = null;

        try {
            if ($this->editId) {
                $item = RencanaAnggaran::where('opd_id', $this->opdId)->find($this->editId);
                if (! $item) {
                    session()->flash('error', 'Data tidak ditemukan.');
                    $this->closeModal();
                    return;
                }
                if ($item->status !== 'draft') {
                    session()->flash('error', 'RKA ini sudah tidak berstatus Draft, tidak dapat diubah.');
                    $this->closeModal();
                    return;
                }
                if (isset($data['path_dokumen']) && $item->path_dokumen) {
                    Storage::disk('dokumen_internal')->delete($item->path_dokumen);
                }
                $nilaiLama = $this->snapshotRka($item);
                $item->update($data);
                $item->refresh();
                $nilaiBaru = $this->snapshotRka($item);
                UserActivityLogger::log(
                    'ubah', 'persediaan', 'rencana-anggaran',
                    "Mengubah RKA {$item->no_rka} ({$nilaiBaru['Nama Kegiatan']}, Pagu Rp " . number_format($item->pagu_anggaran, 0, ',', '.') . ')',
                    'RencanaAnggaran', $item->id, $item->no_rka,
                    $nilaiLama, $nilaiBaru,
                );
                session()->flash('success', 'RKA berhasil diperbarui.');
            } else {
                $data['no_rka'] = $this->generateNoRka();
                $data['total_rincian'] = 0;
                $data['rincian_bulanan'] = array_fill(0, 12, 0);
                $data['status'] = 'draft';
                $data['dibuat_oleh'] = auth()->id();
                $item = $this->simpanBaruDenganRetryNoRka($data);
                $nilaiBaru = $this->snapshotRka($item);
                UserActivityLogger::log(
                    'tambah', 'persediaan', 'rencana-anggaran',
                    "Menambah RKA {$item->no_rka} untuk {$nilaiBaru['Nama Kegiatan']}, Pagu Rp " . number_format($item->pagu_anggaran, 0, ',', '.'),
                    'RencanaAnggaran', $item->id, $item->no_rka,
                    null, $nilaiBaru,
                );
                session()->flash('success', 'RKA berhasil ditambahkan. Silakan tambahkan barang.');
                $rkaBaru = $item;
            }
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                $this->addError('subKegiatanId', 'Kombinasi Sub Kegiatan + Rekening + Sumber Dana ini sudah ada RKA-nya di tahun yang sama.');
                return;
            }
            throw $e;
        }

        $this->closeModal();

        // RKA baru dibuat (bukan edit) -- langsung lanjut ke modal Kelola
        // Detail Barang, biar operator gak perlu klik lagi cari barisnya
        // sendiri di daftar (dikonfirmasi user 2026-08-09).
        if ($rkaBaru) {
            $this->bukaDetail($rkaBaru->id);
        }
    }

    /**
     * `no_rka` digenerate dari hitungan baris per OPD+tahun -- rawan race
     * condition kalau 2 operator OPD YANG SAMA submit RKA persis bersamaan
     * (beda OPD otomatis beda prefix kode, gak akan tabrakan). UNIQUE
     * constraint DB tetap wasit akhir; kalau tabrakan, coba generate ULANG
     * beberapa kali (bukan tampilkan error ke user -- ini nomor sistem yg
     * gak pernah diketik manual, aman di-retry diam2).
     */
    private function simpanBaruDenganRetryNoRka(array $data, int $percobaan = 0): RencanaAnggaran
    {
        try {
            return RencanaAnggaran::create($data);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'no_rka') && $percobaan < 5) {
                $data['no_rka'] = $this->generateNoRka();
                return $this->simpanBaruDenganRetryNoRka($data, $percobaan + 1);
            }
            throw $e;
        }
    }

    private function generateNoRka(): string
    {
        $kodeOpd = Opd::find($this->opdId)?->kode ?? 'OPD';
        $urutan = RencanaAnggaran::where('tahun_anggaran', $this->tahunAnggaran)->where('opd_id', $this->opdId)->count() + 1;

        return "{$this->tahunAnggaran}.{$kodeOpd}." . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Snapshot RKA berlabel human-readable -- dipakai sbg `nilaiLama`/
     * `nilaiBaru` di `UserActivityLogger::log()` supaya log aktivitas
     * BENERAN informatif buat audit operator (bukan cuma "Mengubah RKA
     * X" doang tanpa tau apa yg berubah) -- feedback user 2026-08-09.
     */
    private function snapshotRka(RencanaAnggaran $item): array
    {
        $item->loadMissing(['subKegiatan', 'kodeAnggaran', 'sumberDana', 'pptk']);

        return [
            'No RKA' => $item->no_rka,
            'No Dokumen' => $item->no_dokumen ?: '-',
            'Nama Kegiatan' => $item->subKegiatan?->nama ?? '-',
            'Rekening' => $item->kodeAnggaran ? "{$item->kodeAnggaran->kode} - {$item->kodeAnggaran->nama}" : '-',
            'Sumber Dana' => $item->sumberDana?->nama ?? '-',
            'PPTK' => $item->pptk?->nama ?? '-',
            'Pagu Anggaran' => 'Rp ' . number_format($item->pagu_anggaran, 0, ',', '.'),
            'Total Rincian' => 'Rp ' . number_format($item->total_rincian, 0, ',', '.'),
            'Status' => $item->status,
        ];
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $item = RencanaAnggaran::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        if ($item->status !== 'draft') {
            session()->flash('error', 'RKA ini sudah tidak berstatus Draft, tidak dapat dihapus.');
            return;
        }

        if ($item->path_dokumen) {
            Storage::disk('dokumen_internal')->delete($item->path_dokumen);
        }

        $nilaiLama = $this->snapshotRka($item);
        $item->delete(); // detail ikut kehapus (cascadeOnDelete)
        UserActivityLogger::log(
            'hapus', 'persediaan', 'rencana-anggaran',
            "Menghapus RKA {$nilaiLama['No RKA']} ({$nilaiLama['Nama Kegiatan']}, Pagu {$nilaiLama['Pagu Anggaran']}, Total Rincian {$nilaiLama['Total Rincian']}) beserta seluruh rincian barangnya",
            'RencanaAnggaran', $id, $nilaiLama['No RKA'],
            $nilaiLama, null,
        );
        session()->flash('success', 'RKA berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetHeaderFields();
        $this->resetValidation();
    }

    private function resetHeaderFields()
    {
        $this->editId = null;
        $this->subKegiatanId = null;
        $this->kodeAnggaranId = null;
        $this->sumberDanaId = null;
        $this->paguAnggaran = null;
        $this->noDokumen = null;
        $this->dokumenBukti = null;
    }

    // ─── Import Excel SIPD ───────────────────────────────────────────────
    // Modal & prosesnya ada di komponen terpisah `ImportRka` (agar upload/simulasi tidak
    // me-render ulang halaman ini). Di sini cuma gerbang tombol + refresh setelah selesai.

    /** Import massal SIPD = HANYA Super Admin (keputusan user 2026-11-12). */
    public function bolehImport(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    #[On('rka-diimport')]
    public function setelahImport(): void
    {
        $this->resetPage();
    }

    // ─── Detail (barang per RKA) ────────────────────────────────────────

    public function bukaDetail($rkaId)
    {
        $item = RencanaAnggaran::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($rkaId);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->detailRkaId = $item->id;
        $this->resetDetailFields();
        $this->detailModalOpen = true;
    }

    public function updatedBarangId($value)
    {
        $barang = $value ? Barang::find($value) : null;
        $this->hargaSatuan = $barang?->harga;
    }

    /**
     * Edit baris detail yg SUDAH ada -- sebelumnya cuma tambah+hapus
     * (ubah kuantitas/harga = hapus baris lalu tambah ulang), dikonfirmasi
     * user 2026-08-16 "belum jadi masalah nyata" tapi minta dilengkapi.
     * Populate form yg SAMA dgn tambahDetail(), `tambahDetail()` sendiri
     * BRANCH create/update berdasar `$editDetailId` -- BUKAN method
     * terpisah, biar 1 form modal tetap dipakai ulang persis sama utk
     * tambah maupun ubah (pola sama spt modal Tambah/Edit RKA header).
     */
    public function editDetail($id)
    {
        $rka = RencanaAnggaran::find($this->detailRkaId);
        if (! $rka) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        if ($rka->status !== 'draft') {
            session()->flash('error', 'RKA ini sudah tidak berstatus Draft, tidak dapat mengubah detail.');
            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $detail = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->find($id);
        if (! $detail) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $this->editDetailId = $detail->id;
        $this->barangId = $detail->barang_id;
        $this->kuantitas = $detail->kuantitas;
        $this->hargaSatuan = $detail->harga_satuan;
        $this->resetValidation();
    }

    public function batalEditDetail()
    {
        $this->resetDetailFields();
        $this->resetValidation();
    }

    public function tambahDetail()
    {
        $rka = RencanaAnggaran::find($this->detailRkaId);
        if (! $rka) {
            session()->flash('error', 'Data tidak ditemukan.');
            $this->detailModalOpen = false;
            return;
        }

        if ($rka->status !== 'draft') {
            $this->addError('barangId', 'RKA ini sudah tidak berstatus Draft, tidak dapat menambah detail lagi.');
            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            $this->detailModalOpen = false;
            return;
        }

        $this->validate([
            'barangId' => 'required|exists:barang,id',
            'kuantitas' => 'required|numeric|min:0.01',
            'hargaSatuan' => 'required|numeric|min:0',
        ]);

        $subtotalBaru = $this->kuantitas * $this->hargaSatuan;

        // Baris yg sedang diedit dikeluarkan dulu dari perhitungan "rincian
        // saat ini" -- kalau tidak, subtotal LAMA baris ini ikut kehitung
        // dobel bareng subtotal BARU-nya sendiri saat cek sisa pagu.
        $rincianSaatIni = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)
            ->when($this->editDetailId, fn ($q) => $q->where('id', '!=', $this->editDetailId))
            ->sum('subtotal');

        if (($rincianSaatIni + $subtotalBaru) > $rka->pagu_anggaran) {
            $sisa = $rka->pagu_anggaran - $rincianSaatIni;
            $this->addError('hargaSatuan', 'Melebihi Pagu Anggaran. Sisa pagu yang tersedia: Rp ' . number_format(max($sisa, 0), 0, ',', '.'));
            return;
        }

        $barang = Barang::find($this->barangId);

        if ($this->editDetailId) {
            $detail = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->find($this->editDetailId);
            if (! $detail) {
                session()->flash('error', 'Data tidak ditemukan.');
                $this->resetDetailFields();
                return;
            }

            $nilaiLama = ['Barang' => $detail->barang?->nama, 'Kuantitas' => $detail->kuantitas, 'Harga Satuan' => $detail->harga_satuan, 'Subtotal' => $detail->subtotal];

            try {
                $detail->update([
                    'barang_id' => $this->barangId,
                    'kuantitas' => $this->kuantitas,
                    'harga_satuan' => $this->hargaSatuan,
                    'subtotal' => $subtotalBaru,
                ]);
            } catch (QueryException $e) {
                if ($e->getCode() === '23000') {
                    $this->addError('barangId', 'Barang ini sudah ada di baris lain RKA yang sama.');
                    return;
                }
                throw $e;
            }

            $this->hitungUlangRincian($rka);
            UserActivityLogger::log(
                'ubah', 'persediaan', 'rencana-anggaran',
                "Mengubah barang {$barang?->nama} di RKA {$rka->no_rka}",
                'RencanaAnggaranDetail', $detail->id, $rka->no_rka,
                $nilaiLama, ['Barang' => $barang?->nama, 'Kuantitas' => $this->kuantitas, 'Harga Satuan' => $this->hargaSatuan, 'Subtotal' => $subtotalBaru],
            );
            $this->resetDetailFields();
            session()->flash('success', 'Baris detail berhasil diubah.');
            return;
        }

        try {
            $detail = RencanaAnggaranDetail::create([
                'rencana_anggaran_id' => $rka->id,
                'barang_id' => $this->barangId,
                'kuantitas' => $this->kuantitas,
                'harga_satuan' => $this->hargaSatuan,
                'subtotal' => $subtotalBaru,
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                $this->addError('barangId', 'Barang ini sudah ada di RKA yang sama. Hapus baris lama dulu kalau mau ubah kuantitas/harga.');
                return;
            }
            throw $e;
        }

        $this->hitungUlangRincian($rka);
        UserActivityLogger::log(
            'tambah', 'persediaan', 'rencana-anggaran',
            "Menambah barang {$barang?->nama} ({$this->kuantitas} {$barang?->satuan} x Rp " . number_format($this->hargaSatuan, 0, ',', '.') . " = Rp " . number_format($subtotalBaru, 0, ',', '.') . ") ke RKA {$rka->no_rka}",
            'RencanaAnggaranDetail', $detail->id, $rka->no_rka,
            null, ['Barang' => $barang?->nama, 'Kuantitas' => $this->kuantitas, 'Satuan' => $barang?->satuan, 'Harga Satuan' => $this->hargaSatuan, 'Subtotal' => $subtotalBaru, 'RKA' => $rka->no_rka],
        );
        $this->resetDetailFields();
        session()->flash('success', 'Baris detail berhasil ditambahkan.');
    }

    public function hapusDetail($id)
    {
        $rka = RencanaAnggaran::find($this->detailRkaId);
        if (! $rka) {
            return;
        }

        if ($rka->status !== 'draft') {
            session()->flash('error', 'RKA ini sudah tidak berstatus Draft, tidak dapat menghapus detail.');
            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $detail = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->with('barang')->find($id);
        if (! $detail) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $nilaiLama = ['Barang' => $detail->barang?->nama, 'Kuantitas' => $detail->kuantitas, 'Harga Satuan' => $detail->harga_satuan, 'Subtotal' => $detail->subtotal, 'RKA' => $rka->no_rka];
        $detail->delete();
        $this->hitungUlangRincian($rka);
        UserActivityLogger::log(
            'hapus', 'persediaan', 'rencana-anggaran',
            "Menghapus barang {$nilaiLama['Barang']} (Rp " . number_format($nilaiLama['Subtotal'], 0, ',', '.') . ") dari RKA {$rka->no_rka}",
            'RencanaAnggaranDetail', $id, $rka->no_rka,
            $nilaiLama, null,
        );
        session()->flash('success', 'Baris detail berhasil dihapus.');
    }

    private function hitungUlangRincian(RencanaAnggaran $rka): void
    {
        $total = RencanaAnggaranDetail::where('rencana_anggaran_id', $rka->id)->sum('subtotal');
        $rka->update(['total_rincian' => $total]);
    }

    public function closeDetailModal()
    {
        $this->detailModalOpen = false;
        $this->detailRkaId = null;
        $this->resetDetailFields();
        $this->resetValidation();
    }

    private function resetDetailFields()
    {
        $this->editDetailId = null;
        $this->barangId = null;
        $this->kuantitas = null;
        $this->hargaSatuan = null;
    }
}
