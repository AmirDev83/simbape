<?php

namespace App\Livewire\Persediaan\BeritaAcaraStokOpname;

use App\Exports\BeritaAcaraStokOpnameExport;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\DataPengurusPekerjaan;
use App\Models\ItemStokOpnameFisik;
use App\Models\Opd;
use App\Models\PeriodeStokOpname;
use App\Models\StokOpname;
use App\Models\StokOpnameFisik;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Stok Opname -- redesain besar 2026-08-15 (menggantikan pola staging-modal
 * lama), lihat memory session "laporan-persediaan-design" bagian "REDESAIN
 * BESAR" utk spek lengkap yg jadi acuan. Menu tetap "Stok Opname" (BUKAN
 * "Berita Acara" -- istilah itu cuma dipakai pas dicetak), namespace
 * class TETAP `BeritaAcaraStokOpname` (historis, HINDARI bentrok dgn
 * `Persediaan\StokOpname\Index` yg sudah dipakai "Saldo Stok").
 *
 * 1 COMPONENT, 2 TAMPILAN TOTAL BEDA via `$istimewa`:
 * - Operator (OPD/UPT): 1 sesi per tahun, grid SEMUA barang yg py transaksi
 *   tahun itu (`StokOpname::stokUntukTahun()`), kolom Fisik diedit LANGSUNG
 *   inline (autosave per baris, BUKAN staging+tombol tambah).
 * - Super Admin/Admin: daftar LINTAS OPD/UPT semua sesi yg PERNAH "Buka"
 *   (baris tercipta = otomatis masuk daftar, OPD yg gak stok opname tahun
 *   itu gak muncul), tombol Tolak (alasan wajib) di Detail.
 *
 * Penyesuaian stok saat "Tutup" pakai `StokOpname::upsertMutasi()` --
 * idempotent by design (snapshot ulang sisa_buku PERSIS sebelum tiap kali
 * Tutup), aman utk siklus Tutup->Tolak->edit ulang->Tutup lagi TANPA
 * dobel-hitung. JANGAN reimplementasi logic ini.
 */
class Index extends Component
{
    use ChecksMenuAction, WithPagination, DenganPerPage;

    public $opdId = null;

    public $unitKerjaId = null;

    #[Url]
    public $tahun;

    // ── Operator ──
    public array $fisikValues = [];
    public array $keteranganValues = [];

    // ── Super Admin: daftar + detail + tolak ──
    #[Url]
    public $filterOpdId = null;

    public $detailId;
    public $isDetailOpen = false;

    public $tolakId;
    public $isTolakOpen = false;
    public $alasanTolak;

    public function mount()
    {
        $this->tahun = $this->tahun ?: date('Y');
        $this->filterOpdId = $this->filterOpdId ?: \App\Support\OpdAktif::ambil()[0];
    }

    public function updatedOpdId(): void
    {
        $this->unitKerjaId = null;
    }

    public function pilihUnitKerja($id)
    {
        $this->unitKerjaId = $id;
    }

    public function updatingTahun(): void
    {
        $this->resetPage();
    }

    public function updatingFilterOpdId(): void
    {
        $this->resetPage();
    }

    /**
     * Cek periode utk TAHUN yang sedang di-opname ($this->tahun) -- BUKAN
     * tahun berjalan/hari ini (2026-08-16, susulan: periode sekarang
     * disimpan per tahun di `periode_stok_opname`, bukan 1 pasang tanggal
     * global lagi). "Aktif" WAJIB dua-duanya benar: `status='buka'`
     * (override manual Admin) DAN hari ini di dalam rentang tanggal.
     */
    private function cekPeriodeAktif(): array
    {
        $periode = PeriodeStokOpname::where('tahun', $this->tahun)->first();

        if (! $periode) {
            return ['aktif' => false, 'mulai' => null, 'selesai' => null, 'alasan' => 'belum_diatur'];
        }

        $mulai = $periode->tanggal_mulai->format('Y-m-d');
        $selesai = $periode->tanggal_selesai->format('Y-m-d');
        $hariIni = now()->format('Y-m-d');

        if ($periode->status !== 'buka') {
            return ['aktif' => false, 'mulai' => $mulai, 'selesai' => $selesai, 'alasan' => 'ditutup_manual'];
        }
        if ($hariIni < $mulai) {
            return ['aktif' => false, 'mulai' => $mulai, 'selesai' => $selesai, 'alasan' => 'belum_mulai'];
        }
        if ($hariIni > $selesai) {
            return ['aktif' => false, 'mulai' => $mulai, 'selesai' => $selesai, 'alasan' => 'sudah_berakhir'];
        }

        return ['aktif' => true, 'mulai' => $mulai, 'selesai' => $selesai, 'alasan' => null];
    }

    public function render()
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();

        if ($istimewa) {
            return $this->renderAdmin($istimewa);
        }

        return $this->renderOperator($istimewa);
    }

    // ─── Tampilan Operator ─────────────────────────────────────────────

    private function renderOperator(bool $istimewa)
    {
        $this->opdId = auth()->user()->pegawai?->opd_id;
        $this->unitKerjaId = auth()->user()->unitKerjaScopeId();

        $opd = $this->opdId ? Opd::find($this->opdId) : null;
        $periode = $this->cekPeriodeAktif();

        $sesi = $this->opdId
            ? StokOpnameFisik::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->where('tahun', $this->tahun)
                ->with(['pengurusBarang', 'item.barang.jenisBarang'])
                ->first()
            : null;

        if ($sesi) {
            foreach ($sesi->item as $it) {
                $this->fisikValues[$it->id] = $this->fisikValues[$it->id] ?? (float) $it->sisa_fisik;
                $this->keteranganValues[$it->id] = $this->keteranganValues[$it->id] ?? $it->keterangan;
            }
        }

        $pengurusBarangAktif = $this->opdId
            ? DataPengurusPekerjaan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('jabatan', 'pengurus_barang')->with('pegawai')->first()
            : null;

        return view('livewire.persediaan.berita-acara-stok-opname.index', [
            'istimewa' => $istimewa,
            'opd' => $opd,
            'periode' => $periode,
            'sesi' => $sesi,
            'pengurusBarangAktif' => $pengurusBarangAktif,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
        ])->layout('layouts.app');
    }

    public function bukaStokOpname()
    {
        if (! $this->opdId) {
            session()->flash('error', 'Data OPD tidak ditemukan.');
            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_tambah')) {
            return;
        }

        $periode = $this->cekPeriodeAktif();
        if (! $periode['aktif']) {
            session()->flash('error', 'Periode Stok Opname sedang tidak aktif.');
            return;
        }

        $sudahAda = StokOpnameFisik::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('tahun', $this->tahun)->exists();
        if ($sudahAda) {
            session()->flash('error', 'Sudah ada sesi Stok Opname utk tahun ini.');
            return;
        }

        $pengurusBarang = DataPengurusPekerjaan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('jabatan', 'pengurus_barang')->first();
        if (! $pengurusBarang) {
            session()->flash('error', 'Pengurus Barang belum ditetapkan untuk OPD/UPT ini. Lengkapi dulu di menu Data Pengurus Pekerjaan.');
            return;
        }

        $barangTahunIni = StokOpname::stokUntukTahun($this->opdId, $this->unitKerjaId, (int) $this->tahun);
        if ($barangTahunIni->isEmpty()) {
            session()->flash('error', "Belum ada barang bertransaksi di tahun {$this->tahun} untuk OPD/UPT ini -- tidak ada yang perlu diperiksa.");
            return;
        }

        $sesi = null;

        DB::transaction(function () use ($pengurusBarang, $barangTahunIni, &$sesi) {
            $sesi = $this->simpanSesiBaruDenganRetryNoTransaksi([
                'opd_id' => $this->opdId,
                'unit_kerja_id' => $this->unitKerjaId,
                'tgl_opname' => date('Y-m-d'),
                'tahun' => $this->tahun,
                'pengurus_barang_id' => $pengurusBarang->pegawai_id,
                'pangkat_golongan' => $pengurusBarang->pegawai?->pangkat_golongan,
                'status' => 'buka',
                'dibuat_oleh' => auth()->id(),
            ]);

            foreach ($barangTahunIni as $s) {
                ItemStokOpnameFisik::create([
                    'stok_opname_fisik_id' => $sesi->id,
                    'barang_id' => $s->barang_id,
                    'sisa_buku' => $s->qty_akhir,
                    'sisa_fisik' => 0,
                    'harga_satuan' => $s->harga_satuan,
                ]);
            }
        });

        UserActivityLogger::log(
            'tambah', 'persediaan', 'stok-opname',
            "Membuka Stok Opname {$sesi->no_transaksi} ({$barangTahunIni->count()} barang)",
            'StokOpnameFisik', $sesi->id, $sesi->no_transaksi,
            null, ['No Transaksi' => $sesi->no_transaksi, 'Jumlah Barang' => $barangTahunIni->count()],
        );

        session()->flash('success', "Stok Opname {$sesi->no_transaksi} berhasil dibuka. Silakan isi kolom Fisik per barang.");
        $this->fisikValues = [];
        $this->keteranganValues = [];
    }

    private function simpanSesiBaruDenganRetryNoTransaksi(array $data, int $percobaan = 0): StokOpnameFisik
    {
        $kodeOpd = Opd::find($this->opdId)?->kode ?? 'OPD';
        $urutan = StokOpnameFisik::where('opd_id', $this->opdId)->where('tahun', $this->tahun)->count() + 1;
        $data['no_transaksi'] = "{$this->tahun}.{$kodeOpd}.SO." . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);

        try {
            return StokOpnameFisik::create($data);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'no_transaksi') && $percobaan < 5) {
                return $this->simpanSesiBaruDenganRetryNoTransaksi($data, $percobaan + 1);
            }
            throw $e;
        }
    }

    /** Autosave -- dipanggil Livewire otomatis tiap `fisikValues.{itemId}` berubah. TIDAK dilog per baris (dikonfirmasi user, hindari ribuan baris log). */
    /**
     * Tombol Simpan eksplisit per baris -- dikoreksi user 2026-08-16:
     * "baiknya pake tombol aja; lebih pasti" (ganti dari autosave
     * debounce). `fisikValues`/`keteranganValues` tetap `wire:model`
     * DEFERRED (BUKAN `.live`) -- nilai baru terkirim ke server pas
     * tombol ini diklik, 1 request pasti, bukan nebak-nebak timing debounce.
     */
    public function simpanBaris($itemId)
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $item = ItemStokOpnameFisik::whereHas('stokOpnameFisik', fn ($q) => $q->where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('status', 'buka'))->find($itemId);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan atau sesi sudah ditutup.');
            return;
        }

        $fisik = $this->fisikValues[$itemId] ?? 0;
        $item->update([
            'sisa_fisik' => is_numeric($fisik) ? $fisik : 0,
            'keterangan' => $this->keteranganValues[$itemId] ?? null,
        ]);

        session()->flash('success', "Fisik {$item->barang?->nama} tersimpan.");
    }

    public function tutup($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_verifikasi')) {
            return;
        }

        $sesi = StokOpnameFisik::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->with('item.barang.jenisBarang')->find($id);
        if (! $sesi) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        if ($sesi->status !== 'buka') {
            session()->flash('error', 'Sesi ini sudah ditutup.');
            return;
        }

        $tahunBerjalan = (int) now()->format('Y');
        $bulanBerjalan = (int) now()->format('n');

        DB::transaction(function () use ($sesi, $tahunBerjalan, $bulanBerjalan) {
            // Snapshot ULANG sisa_buku persis sebelum menutup -- supaya
            // selisih & penyesuaian selalu dari kondisi TERKINI (idempotent
            // utk siklus Tolak->edit ulang->Tutup lagi, lihat docblock).
            // WAJIB `stokTerkini()` (total NYATA saat ini, lintas periode),
            // BUKAN `stokUntukTahun()` (baris beku tahun yg di-opname) --
            // dikoreksi setelah ditemukan bug nyata: penyesuaian Tutup
            // pertama tercatat di periode BERJALAN (skrng), bukan di tahun
            // yg di-opname (histori tahun lalu sengaja tidak ditulis ulang).
            // Kalau snapshot "sisa buku" tetap baca `stokUntukTahun()` yg
            // beku, siklus Tolak->koreksi->Tutup lagi jadi TIDAK melihat
            // penyesuaian pertama & dobel-mengurangi stok.
            $stokTerkini = StokOpname::stokTerkini($sesi->opd_id, $sesi->unit_kerja_id)->keyBy('barang_id');

            foreach ($sesi->item as $it) {
                $sisaBukuTerkini = (float) ($stokTerkini->get($it->barang_id)?->qty_akhir ?? 0);
                $it->update(['sisa_buku' => $sisaBukuTerkini]);

                $selisih = (float) $it->sisa_fisik - $sisaBukuTerkini;
                if (abs($selisih) < 0.001) {
                    continue;
                }

                StokOpname::upsertMutasi(
                    $tahunBerjalan, $bulanBerjalan, $sesi->opd_id, $sesi->unit_kerja_id, $it->barang_id,
                    $selisih > 0 ? 'masuk' : 'keluar',
                    abs($selisih), abs($selisih) * (float) $it->harga_satuan,
                    $it->barang?->nama, $it->barang?->satuan, $it->barang?->jenisBarang?->nama,
                    (float) $it->harga_satuan, auth()->id(),
                );
            }

            $sesi->update([
                'status' => 'tutup',
                'status_persetujuan' => 'disetujui',
                'diselesaikan_oleh' => auth()->id(),
                'diselesaikan_pada' => now(),
            ]);
        });

        UserActivityLogger::log(
            'verifikasi', 'persediaan', 'stok-opname',
            "Menutup Stok Opname {$sesi->no_transaksi} -- stok sistem disesuaikan mengikuti hasil fisik",
            'StokOpnameFisik', $sesi->id, $sesi->no_transaksi,
            ['Status' => 'buka'], ['Status' => 'tutup'],
        );

        session()->flash('success', "Stok Opname {$sesi->no_transaksi} berhasil ditutup. Stok sistem sudah disesuaikan.");
    }

    /**
     * Export Excel Berita Acara -- dipanggil dari kedua tampilan (Operator
     * atas sesi miliknya sendiri, Admin atas sesi OPD/UPT mana pun). Guard
     * scope manual di sini (BUKAN percaya `$this->opdId`/`unitKerjaId` yg
     * bisa beda konteks antara Operator/Admin) -- Operator harus tetap
     * dibatasi ke OPD/UPT sendiri walau method ini dipanggil dari kedua
     * render(), sama pola guard `findInScope()` yg dipakai modul lain.
     */
    public function exportExcel($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_ekspor')) {
            return;
        }

        $sesi = StokOpnameFisik::with(['opd', 'unitKerja', 'pengurusBarang', 'item.barang'])->find($id);
        if (! $sesi) {
            session()->flash('error', 'Data tidak ditemukan.');

            return;
        }

        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();
        if (! $istimewa && ($sesi->opd_id !== $user->pegawai?->opd_id || $sesi->unit_kerja_id !== $user->unitKerjaScopeId())) {
            session()->flash('error', 'Anda tidak memiliki akses ke Stok Opname ini.');

            return;
        }

        $namaFile = "BAP_Stok_Opname_{$sesi->no_transaksi}.xlsx";

        return Excel::download(new BeritaAcaraStokOpnameExport($sesi), $namaFile);
    }

    // ─── Tampilan Super Admin/Admin ────────────────────────────────────

    private function renderAdmin(bool $istimewa)
    {
        $daftar = StokOpnameFisik::with(['opd', 'unitKerja', 'pengurusBarang'])
            ->when($this->filterOpdId, fn ($q) => $q->where('opd_id', $this->filterOpdId))
            ->where('tahun', $this->tahun)
            ->withCount('item')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $detail = $this->detailId ? StokOpnameFisik::with(['opd', 'unitKerja', 'pengurusBarang', 'item.barang.jenisBarang'])->find($this->detailId) : null;
        $tolakSesi = $this->tolakId ? StokOpnameFisik::with(['opd', 'unitKerja'])->find($this->tolakId) : null;

        return view('livewire.persediaan.berita-acara-stok-opname.index-admin', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'daftar' => $daftar,
            'detail' => $detail,
            'tolakSesi' => $tolakSesi,
        ])->layout('layouts.app');
    }

    public function lihatDetail($id)
    {
        $this->detailId = $id;
        $this->isDetailOpen = true;
    }

    public function tutupDetail()
    {
        $this->isDetailOpen = false;
        $this->detailId = null;
    }

    public function bukaTolak($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_verifikasi')) {
            return;
        }

        $this->tolakId = $id;
        $this->alasanTolak = null;
        $this->resetValidation();
        $this->isTolakOpen = true;
    }

    public function tutupTolak()
    {
        $this->isTolakOpen = false;
        $this->tolakId = null;
        $this->alasanTolak = null;
        $this->resetValidation();
    }

    public function tolak($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_verifikasi')) {
            return;
        }

        $this->validate(['alasanTolak' => 'required|string|min:5']);

        $sesi = StokOpnameFisik::find($id);
        if (! $sesi) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        // Sengaja TIDAK membatalkan penyesuaian stok yang mungkin sudah
        // terjadi (kalau sesi ini sebelumnya sudah Tutup) -- dikonfirmasi
        // user: buku dibiarkan apa adanya, Tutup berikutnya akan snapshot
        // ulang & hitung selisih dari kondisi TERKINI (idempotent by design,
        // lihat docblock class).
        $sesi->update([
            'status' => 'buka',
            'status_persetujuan' => 'ditolak',
            'alasan_penolakan' => $this->alasanTolak,
            'ditolak_oleh' => auth()->id(),
            'ditolak_pada' => now(),
        ]);

        UserActivityLogger::log(
            'ubah', 'persediaan', 'stok-opname',
            "Menolak Stok Opname {$sesi->no_transaksi} -- {$this->alasanTolak}",
            'StokOpnameFisik', $sesi->id, $sesi->no_transaksi,
            ['Status Persetujuan' => 'disetujui'], ['Status Persetujuan' => 'ditolak'],
        );

        session()->flash('success', "Stok Opname {$sesi->no_transaksi} ditolak, dikembalikan ke status Buka.");
        $this->tutupTolak();
        $this->tutupDetail();
    }
}
