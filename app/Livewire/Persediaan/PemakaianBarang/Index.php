<?php

namespace App\Livewire\Persediaan\PemakaianBarang;

use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\ItemPemakaianBarang;
use App\Models\Opd;
use App\Models\Pegawai;
use App\Models\PemakaianBarang;
use App\Models\Ruangan;
use App\Models\StokOpname;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Pemakaian Barang -- menu pertama modul Operasional, distribusi barang
 * dari gudang persediaan OPD/UPT ke Ruangan (unit internal) tujuan. Lihat
 * memory session "operasional-penyaluran-design" utk desain lengkap &
 * docblock model `PemakaianBarang`.
 *
 * BEDA dari Penerimaan Hibah (meski pola 1-tahap & staging barang SAMA):
 * - Arahnya KELUAR -- verifikasi MENGURANGI `stok_opname`, bukan menambah
 *   (`StokOpname::upsertMutasi(arah: 'keluar')`).
 * - Barang dipilih HANYA dari yg py stok tersedia (`StokOpname::stokTerkini()`
 *   qty_akhir>0), BUKAN bebas dari semua barang aktif.
 * - `ruangan_id` (tujuan) + `penerima_id` (PIC pegawai, dropdown) WAJIB.
 * - Tidak ada upload dokumen (internal, gak ada bukti eksternal).
 */
class Index extends Component
{
    use ChecksMenuAction, WithPagination;

    #[Url]
    public $opdId = null;

    #[Url]
    public $unitKerjaId = null;

    #[Url]
    public $tahunAnggaran;

    #[Url]
    public $cari = '';

    #[Url]
    public $statusFilter = '';

    public $isModalOpen = false;
    public $editId;
    public $ruanganId;
    public $penerimaId;
    public $noDokumen;
    public $tglDokumen;
    public $keterangan;

    // ── Tambah Ruangan langsung dari form Pemakaian ──
    public $ruanganModalOpen = false;
    public $namaRuanganBaru;
    public array $itemDipilih = [];
    public $barangId;
    public $kuantitasBaru;
    public $hargaBaru;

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

    public function updatingUnitKerjaId(): void
    {
        $this->resetPage();
    }

    public function updatingCari(): void
    {
        $this->resetPage();
    }

    public function updatingTahunAnggaran(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    private function terapkanPencarian(Builder $query): Builder
    {
        if (! $this->cari) {
            return $query;
        }

        $cari = $this->cari;

        return $query->where(function ($q) use ($cari) {
            $q->where('no_transaksi', 'like', "%{$cari}%")
                ->orWhere('no_dokumen', 'like', "%{$cari}%")
                ->orWhereHas('ruangan', fn ($q2) => $q2->where('nama', 'like', "%{$cari}%"));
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
        $jumlahTotal = 0;
        $jumlahDraft = 0;
        $jumlahTerverifikasi = 0;

        if ($this->opdId) {
            $queryDasar = fn () => PemakaianBarang::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->whereYear('created_at', $this->tahunAnggaran);

            $jumlahTotal = $queryDasar()->count();
            $jumlahTerverifikasi = $queryDasar()->where('status', 'terverifikasi')->count();
            $jumlahDraft = $jumlahTotal - $jumlahTerverifikasi;

            $query = $queryDasar();
            if ($this->statusFilter) {
                $query->where('status', $this->statusFilter);
            }

            $daftar = $this->terapkanPencarian($query)
                ->withCount('item')
                ->with(['ruangan', 'penerima'])
                ->orderByDesc('id')
                ->paginate(10);
        }

        // Barang dipilih HANYA dari yg py stok tersedia (qty_akhir>0) --
        // BEDA dari Penerimaan Hibah yg bebas dari semua barang aktif,
        // krn ini KELUAR (barangnya harus benar2 ada fisiknya di gudang).
        $barangIdSudahDipilih = collect($this->itemDipilih)->pluck('barangId')->all();
        $barangList = collect();
        if ($this->opdId) {
            $barangList = StokOpname::stokTerkini($this->opdId, $this->unitKerjaId)
                ->filter(fn ($s) => $s->qty_akhir > 0 && ! in_array($s->barang_id, $barangIdSudahDipilih))
                ->map(fn ($s) => (object) [
                    'id' => $s->barang_id,
                    'nama' => "{$s->nama_barang} (sisa " . rtrim(rtrim(number_format($s->qty_akhir, 2, ',', '.'), '0'), ',') . " {$s->satuan})",
                    'qtyTersedia' => (float) $s->qty_akhir,
                    'satuan' => $s->satuan,
                    'hargaSatuan' => (float) $s->harga_satuan,
                ])
                ->sortBy('nama')
                ->values();
        }

        $totalDipilih = collect($this->itemDipilih)->sum('subtotal');

        $ruanganList = $this->opdId
            ? Ruangan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('status_aktif', true)->orderBy('nama')->get()
            : collect();

        $pegawaiList = $this->opdId
            ? Pegawai::where('opd_id', $this->opdId)
                ->when($this->unitKerjaId, fn ($q) => $q->where('unit_kerja_id', $this->unitKerjaId), fn ($q) => $q->whereNull('unit_kerja_id'))
                ->where('status_aktif', true)->orderBy('nama')->get()
            : collect();

        $itemEdit = $this->editId ? PemakaianBarang::with(['ruangan', 'penerima'])->find($this->editId) : null;

        return view('livewire.persediaan.pemakaian-barang.index', [
            'istimewa' => $istimewa,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opd' => $opd,
            'unitKerjaList' => $unitKerjaList,
            'unitKerjaTerpilih' => $unitKerjaTerpilih,
            'daftar' => $daftar,
            'jumlahTotal' => $jumlahTotal,
            'jumlahDraft' => $jumlahDraft,
            'jumlahTerverifikasi' => $jumlahTerverifikasi,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'barangList' => $barangList,
            'ruanganList' => $ruanganList,
            'pegawaiList' => $pegawaiList,
            'totalDipilih' => $totalDipilih,
            'itemEdit' => $itemEdit,
        ])->layout('layouts.app');
    }

    // ─── Tambah/Edit ────────────────────────────────────────────────────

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
        $item = PemakaianBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->with('item.barang')->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        // Sengaja TIDAK diblok di sini kalau status != draft -- modal yang
        // sama dipakai utk MELIHAT transaksi yang sudah terverifikasi juga
        // (read-only, blade yang kunci input berdasarkan $itemEdit->status).

        $this->resetForm();
        $this->editId = $item->id;
        $this->ruanganId = $item->ruangan_id;
        $this->penerimaId = $item->penerima_id;
        $this->noDokumen = $item->no_dokumen;
        $this->tglDokumen = $item->tgl_dokumen?->format('Y-m-d');
        $this->keterangan = $item->keterangan;

        $this->itemDipilih = $item->item->map(fn ($it) => [
            'barangId' => $it->barang_id,
            'nama' => $it->barang?->nama,
            'satuan' => $it->barang?->satuan,
            'kuantitas' => (float) $it->kuantitas,
            'harga' => (float) $it->harga_satuan,
            'subtotal' => (float) $it->subtotal,
        ])->all();

        $this->isModalOpen = true;
    }

    public function bukaRuangan()
    {
        if (! $this->izinkanRute('persediaan.ruangan.index', 'boleh_tambah')) {
            session()->flash('error', 'Anda tidak memiliki izin menambah Ruangan.');
            return;
        }

        $this->namaRuanganBaru = null;
        $this->resetValidation('namaRuanganBaru');
        $this->ruanganModalOpen = true;
    }

    public function simpanRuangan()
    {
        if (! $this->izinkanRute('persediaan.ruangan.index', 'boleh_tambah')) {
            $this->ruanganModalOpen = false;
            session()->flash('error', 'Anda tidak memiliki izin menambah Ruangan.');
            return;
        }

        $user = auth()->user();
        if (! $user->isSuperAdmin() && ! $user->isAdmin()) {
            $this->opdId = $user->pegawai?->opd_id;
            $this->unitKerjaId = $user->unitKerjaScopeId();
        }
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $this->validate(['namaRuanganBaru' => 'required|string|max:100'], [
            'required' => 'Nama Ruangan wajib diisi.',
            'max' => 'Nama Ruangan terlalu panjang (maks :max karakter).',
        ]);
        $nama = trim($this->namaRuanganBaru);

        if (Ruangan::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->where('nama', $nama)->exists()) {
            $this->addError('namaRuanganBaru', 'Ruangan dengan nama ini sudah ada. Pilih dari daftar.');
            return;
        }

        $ruangan = Ruangan::buatDenganKode([
            'opd_id' => $this->opdId,
            'unit_kerja_id' => $this->unitKerjaId,
            'nama' => $nama,
            'status_aktif' => true,
            'dibuat_oleh' => auth()->id(),
        ]);
        UserActivityLogger::log('tambah', 'persediaan', 'ruangan', "Menambah data Ruangan baru: {$nama} ({$ruangan->kode})", 'Ruangan', $ruangan->id, $nama);

        $this->ruanganId = $ruangan->id;
        $this->ruanganModalOpen = false;
        $this->resetValidation('ruanganId');
        session()->flash('success', 'Ruangan ditambahkan dan dipilih.');
    }

    public function updatedBarangId($value)
    {
        $barang = $value ? StokOpname::stokTerkini($this->opdId, $this->unitKerjaId)->firstWhere('barang_id', (int) $value) : null;
        $this->kuantitasBaru = null;
        $this->hargaBaru = $barang?->harga_satuan;
    }

    public function tambahItemKeStaging()
    {
        $this->validate([
            'barangId' => 'required|exists:barang,id',
            'kuantitasBaru' => 'required|numeric|min:0.01',
            'hargaBaru' => 'required|numeric|min:0',
        ]);

        if (collect($this->itemDipilih)->pluck('barangId')->contains((int) $this->barangId)) {
            $this->addError('barangId', 'Barang ini sudah ditambahkan. Hapus dulu barisnya kalau mau ubah kuantitas/harga.');
            return;
        }

        $stok = StokOpname::stokTerkini($this->opdId, $this->unitKerjaId)->firstWhere('barang_id', (int) $this->barangId);
        $kuantitas = (float) $this->kuantitasBaru;

        // Toast (session flash), BUKAN addError() -- dikoreksi user 2026-08-15:
        // pesan addError di kolom sempit "Kuantitas" (w-28) bikin layout
        // geser/berantakan (Harga & tombol Tambah ikut turun). Guard-nya
        // TETAP jalan sama ketatnya, cuma cara nampilkannya yg dipindah.
        if (! $stok || $kuantitas > (float) $stok->qty_akhir) {
            session()->flash('error', 'Kuantitas melebihi sisa stok tersedia (' . rtrim(rtrim(number_format($stok->qty_akhir ?? 0, 2, ',', '.'), '0'), ',') . ' ' . ($stok->satuan ?? '') . ').');
            return;
        }

        $harga = (float) $this->hargaBaru;

        $this->itemDipilih[] = [
            'barangId' => $stok->barang_id,
            'nama' => $stok->nama_barang,
            'satuan' => $stok->satuan,
            'kuantitas' => $kuantitas,
            'harga' => $harga,
            'subtotal' => $kuantitas * $harga,
        ];

        $this->resetSubFormBarang();
    }

    public function hapusItemDariStaging($index)
    {
        unset($this->itemDipilih[$index]);
        $this->itemDipilih = array_values($this->itemDipilih);
    }

    private function resetSubFormBarang(): void
    {
        $this->barangId = null;
        $this->kuantitasBaru = null;
        $this->hargaBaru = null;
        $this->resetValidation(['barangId', 'kuantitasBaru', 'hargaBaru']);
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->editId ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $this->validate([
            'ruanganId' => 'required|exists:ruangan,id',
            'penerimaId' => 'required|exists:pegawai,id',
            'noDokumen' => 'nullable|string|max:100',
            'tglDokumen' => 'nullable|date',
        ]);

        if (empty($this->itemDipilih)) {
            $this->addError('ruanganId', 'Tambahkan minimal 1 barang.');
            return;
        }

        $data = [
            'opd_id' => $this->opdId,
            'unit_kerja_id' => $this->unitKerjaId,
            'ruangan_id' => $this->ruanganId,
            'no_dokumen' => $this->noDokumen,
            'tgl_dokumen' => $this->tglDokumen,
            'penerima_id' => $this->penerimaId,
            'keterangan' => $this->keterangan,
            'total_nilai' => collect($this->itemDipilih)->sum('subtotal'),
        ];

        $item = null;

        DB::transaction(function () use ($data, &$item) {
            if ($this->editId) {
                $item = PemakaianBarang::where('opd_id', $this->opdId)->find($this->editId);
                if (! $item || $item->status !== 'draft') {
                    throw new \RuntimeException('Data tidak ditemukan atau sudah terverifikasi.');
                }
                $item->update($data);
                ItemPemakaianBarang::where('pemakaian_id', $item->id)->delete();
            } else {
                $data['status'] = 'draft';
                $data['dibuat_oleh'] = auth()->id();
                $item = $this->simpanBaruDenganRetryNoTransaksi($data);
            }

            foreach ($this->itemDipilih as $b) {
                ItemPemakaianBarang::create([
                    'pemakaian_id' => $item->id,
                    'barang_id' => $b['barangId'],
                    'kuantitas' => $b['kuantitas'],
                    'harga_satuan' => $b['harga'],
                    'subtotal' => $b['subtotal'],
                ]);
            }
        });

        $namaRuangan = $item->ruangan?->nama ?? Ruangan::find($this->ruanganId)?->nama;
        UserActivityLogger::log(
            $this->editId ? 'ubah' : 'tambah', 'persediaan', 'pemakaian-barang',
            ($this->editId ? 'Mengubah' : 'Membuat') . " Pemakaian Barang {$item->no_transaksi} ke {$namaRuangan}, nilai Rp " . number_format($data['total_nilai'], 0, ',', '.'),
            'PemakaianBarang', $item->id, $item->no_transaksi,
            null, ['No Transaksi' => $item->no_transaksi, 'Nilai' => 'Rp ' . number_format($data['total_nilai'], 0, ',', '.')],
        );

        session()->flash('success', "Pemakaian Barang {$item->no_transaksi} berhasil disimpan.");
        $this->closeModal();
    }

    private function simpanBaruDenganRetryNoTransaksi(array $data, int $percobaan = 0): PemakaianBarang
    {
        $data['no_transaksi'] = $this->generateNoTransaksi();

        try {
            return PemakaianBarang::create($data);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'no_transaksi') && $percobaan < 5) {
                return $this->simpanBaruDenganRetryNoTransaksi($data, $percobaan + 1);
            }
            throw $e;
        }
    }

    private function generateNoTransaksi(): string
    {
        $kodeOpd = Opd::find($this->opdId)?->kode ?? 'OPD';
        $urutan = PemakaianBarang::where('opd_id', $this->opdId)->whereYear('created_at', $this->tahunAnggaran)->count() + 1;

        return "{$this->tahunAnggaran}.{$kodeOpd}.PK." . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    private function resetForm(): void
    {
        $this->editId = null;
        $this->ruanganId = null;
        $this->penerimaId = null;
        $this->noDokumen = null;
        $this->tglDokumen = date('Y-m-d');
        $this->keterangan = null;
        $this->itemDipilih = [];
        $this->resetSubFormBarang();
    }

    // ─── Hapus (hanya draft) ──────────────────────────────────────────────

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $item = PemakaianBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        if ($item->status !== 'draft') {
            session()->flash('error', 'Pemakaian yang sudah terverifikasi tidak dapat dihapus.');
            return;
        }

        $noTransaksi = $item->no_transaksi;
        $item->delete(); // item ikut kehapus (cascadeOnDelete)

        UserActivityLogger::log(
            'hapus', 'persediaan', 'pemakaian-barang',
            "Menghapus Pemakaian Barang {$noTransaksi}",
            'PemakaianBarang', $id, $noTransaksi,
            ['No Transaksi' => $noTransaksi], null,
        );

        session()->flash('success', "Pemakaian Barang {$noTransaksi} berhasil dihapus.");
    }

    // ─── Verifikasi (WAJIB mengurangi stok_opname, mengunci total) ───────

    public function verifikasi($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_verifikasi')) {
            return;
        }

        $item = PemakaianBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->with('item.barang.jenisBarang')->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        if ($item->status !== 'draft') {
            session()->flash('error', 'Pemakaian ini sudah terverifikasi.');
            return;
        }
        if ($item->item->count() === 0) {
            session()->flash('error', 'Belum ada barang -- tidak bisa diverifikasi.');
            return;
        }

        // Guard ULANG stok tersedia pas verifikasi (bukan cuma pas staging) --
        // stok bisa saja sudah berkurang krn Pemakaian LAIN diverifikasi lebih
        // dulu sejak baris ini dibuat draft (race condition antar operator).
        $stokTerkini = StokOpname::stokTerkini($item->opd_id, $item->unit_kerja_id)->keyBy('barang_id');
        foreach ($item->item as $it) {
            $tersedia = (float) ($stokTerkini->get($it->barang_id)?->qty_akhir ?? 0);
            if ((float) $it->kuantitas > $tersedia) {
                session()->flash('error', "Stok {$it->barang?->nama} tidak cukup (tersedia {$tersedia} {$it->barang?->satuan}, diminta {$it->kuantitas}). Ubah dulu kuantitasnya.");
                return;
            }
        }

        $tahun = (int) now()->format('Y');
        $bulan = (int) now()->format('n');

        DB::transaction(function () use ($item, $tahun, $bulan) {
            $item->update([
                'status' => 'terverifikasi',
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
            ]);

            foreach ($item->item as $it) {
                StokOpname::upsertMutasi(
                    $tahun, $bulan, $item->opd_id, $item->unit_kerja_id, $it->barang_id,
                    'keluar', (float) $it->kuantitas, (float) $it->subtotal,
                    $it->barang?->nama, $it->barang?->satuan, $it->barang?->jenisBarang?->nama,
                    (float) $it->harga_satuan, auth()->id(),
                );
            }
        });

        UserActivityLogger::log(
            'verifikasi', 'persediaan', 'pemakaian-barang',
            "Memverifikasi Pemakaian Barang {$item->no_transaksi} -- stok gudang berkurang",
            'PemakaianBarang', $item->id, $item->no_transaksi,
            ['Status' => 'draft'], ['Status' => 'terverifikasi'],
        );

        session()->flash('success', "Pemakaian Barang {$item->no_transaksi} berhasil diverifikasi. Stok gudang berkurang.");
    }
}
