<?php

namespace App\Livewire\Persediaan\PemakaianBarang;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Livewire\Concerns\ChecksMenuAction;
use App\Models\Barang;
use App\Models\ItemPemakaianBarang;
use App\Models\Opd;
use App\Models\Pegawai;
use App\Models\PemakaianBarang;
use App\Models\Ruangan;
use App\Models\StokOpname;
use App\Models\StokOpnameFisik;
use App\Models\UnitKerja;
use App\Services\UserActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use App\Livewire\Concerns\DenganPerPage;
use Livewire\WithPagination;

/**
 * Pemakaian Barang -- menu pertama modul Operasional, distribusi barang
 * dari gudang persediaan OPD/UPT ke Ruangan (unit internal) tujuan. Lihat
 * memory session "operasional-penyaluran-design" utk desain lengkap &
 * docblock model `PemakaianBarang`.
 *
 * BEDA dari Penerimaan Hibah (meski staging barang SAMA):
 * - Arahnya KELUAR -- TANPA verifikasi: Simpan langsung MENGURANGI
 *   `stok_opname`; ubah/hapus mengoreksi pada bulan transaksi asal.
 * - Barang dipilih HANYA dari yg py stok tersedia (`StokOpname::stokTerkini()`
 *   qty_akhir>0), BUKAN bebas dari semua barang aktif.
 * - `ruangan_id` (tujuan) + `penerima_id` (PIC pegawai, dropdown) WAJIB.
 * - Tidak ada upload dokumen (internal, gak ada bukti eksternal).
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use ChecksMenuAction, WithPagination, DenganPerPage;

    public $opdId = null;

    public $unitKerjaId = null;

    #[Url]
    public $tahunAnggaran;

    #[Url]
    public $cari = '';

    #[Url]
    public $statusFilter = '';

    public $isModalOpen = false;
    #[Locked]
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
    public bool $tambahBarangOpen = true; // saat Ubah, form tambah barang disembunyikan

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

    public function exportExcel()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ekspor')) {
            return;
        }
        $pengguna = auth()->user();
        if (! $pengguna->isSuperAdmin() && ! $pengguna->isAdmin()) {
            $this->opdId = $pengguna->pegawai?->opd_id;
            $this->unitKerjaId = $pengguna->unitKerjaScopeId();
        }
        if (! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        $query = \App\Models\PemakaianBarang::query()->where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)
            ->whereYear('created_at', $this->tahunAnggaran)
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter));

        $baris = [];
        foreach ($this->terapkanPencarian($query)->with(['ruangan', 'penerima', 'item.barang'])->orderBy('id')->get() as $t) {
            foreach ($t->item as $i) {
                $baris[] = [
                    $t->no_transaksi, $t->tgl_dokumen?->format('d/m/Y'), $t->no_dokumen, $t->ruangan?->nama, $t->penerima?->nama,
                    $i->barang?->nama, $i->barang?->satuan, (float) $i->kuantitas, (float) $i->harga_satuan, (float) $i->subtotal,
                ];
            }
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\DaftarExport(['No Transaksi', 'Tanggal', 'No Dokumen', 'Ruangan', 'Penerima', 'Barang', 'Satuan', 'Jumlah', 'Harga', 'Subtotal'], $baris),
            "Pemakaian_Barang_{$this->tahunAnggaran}_" . now()->format('Ymd_His') . '.xlsx',
        );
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
        $totalNilai = 0;

        if ($this->opdId) {
            $queryDasar = fn () => PemakaianBarang::where('opd_id', $this->opdId)
                ->where('unit_kerja_id', $this->unitKerjaId)
                ->whereYear('created_at', $this->tahunAnggaran);

            $jumlahTotal = $queryDasar()->count();
            $jumlahTerverifikasi = $queryDasar()->where('status', 'terverifikasi')->count();
            $jumlahDraft = $jumlahTotal - $jumlahTerverifikasi;
            $totalNilai = (float) $queryDasar()->sum('total_nilai');

            $query = $queryDasar();
            if ($this->statusFilter) {
                $query->where('status', $this->statusFilter);
            }

            $daftar = $this->terapkanPencarian($query)
                ->withCount('item')
                ->with(['ruangan', 'penerima'])
                ->orderByDesc('id')
                ->paginate($this->perPage);
        }

        // Barang dipilih HANYA dari yg py stok tersedia (qty_akhir>0) --
        // BEDA dari Penerimaan Hibah yg bebas dari semua barang aktif,
        // krn ini KELUAR (barangnya harus benar2 ada fisiknya di gudang).
        $barangIdSudahDipilih = collect($this->itemDipilih)->pluck('barangId')->all();
        $saldo = $this->opdId ? $this->saldoTersedia() : collect();
        $barangList = $saldo
            ->filter(fn ($s) => $s->qty > 0 && ! in_array($s->barang_id, $barangIdSudahDipilih))
            ->map(fn ($s) => (object) [
                'id' => $s->barang_id,
                'nama' => "{$s->nama} (saldo {$this->angka($s->qty)} {$s->satuan})",
            ])
            ->sortBy('nama')
            ->values();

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
            'totalNilai' => $totalNilai,
            'jumlahTerverifikasi' => $jumlahTerverifikasi,
            'tahunList' => range((int) date('Y') + 1, (int) date('Y') - 2),
            'barangList' => $barangList,
            'saldo' => $saldo,
            'alasanKunci' => $itemEdit ? $this->alasanKunci($itemEdit) : null,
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
        $this->tambahBarangOpen = false;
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

    /**
     * Saldo yang boleh dipakai per barang. Saat mengubah transaksi lama,
     * jumlah milik transaksi itu dikembalikan dulu, dan saldo terendah sejak
     * bulan asalnya yang dipakai (supaya tak ada bulan yang jadi minus).
     */
    private function saldoTersedia()
    {
        $lama = collect();
        $sejak = null;
        if ($this->editId) {
            $trx = PemakaianBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->with('item')->find($this->editId);
            if ($trx && $trx->status === 'terverifikasi') {
                $lama = $trx->item->groupBy('barang_id')->map(fn ($r) => (float) $r->sum('kuantitas'));
                $sejak = $trx->diverifikasi_pada?->format('Ym');
            }
        }

        return StokOpname::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->get()
            ->groupBy('barang_id')
            ->map(function ($rows, $barangId) use ($lama, $sejak) {
                $rows = $rows->sortBy(fn ($r) => sprintf('%04d%02d', $r->tahun_anggaran, $r->bulan))->values();
                $akhir = $rows->last();
                $qty = (float) $akhir->qty_akhir;

                if ($lama->has($barangId)) {
                    $qty = (float) $rows->filter(fn ($r) => sprintf('%04d%02d', $r->tahun_anggaran, $r->bulan) >= $sejak)->min('qty_akhir') + $lama[$barangId];
                }

                return (object) [
                    'barang_id' => (int) $barangId,
                    'nama' => $akhir->nama_barang,
                    'satuan' => $akhir->satuan,
                    'qty' => round($qty, 2),
                    'harga' => (float) $akhir->harga_satuan,
                ];
            });
    }

    private function angka($n): string
    {
        return rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    }

    public function updatedBarangId($value)
    {
        $barang = $value ? $this->saldoTersedia()->get((int) $value) : null;
        $this->kuantitasBaru = $barang?->qty;
        $this->hargaBaru = $barang?->harga;
        $this->resetValidation(['barangId', 'kuantitasBaru', 'hargaBaru']);
    }

    public function updatedKuantitasBaru($value)
    {
        $this->resetValidation('kuantitasBaru');
        $barang = $this->barangId ? $this->saldoTersedia()->get((int) $this->barangId) : null;
        if ($barang && (float) $value > $barang->qty) {
            $this->addError('kuantitasBaru', "Melebihi saldo ({$this->angka($barang->qty)} {$barang->satuan}).");
        }
    }

    /** Jumlah barang di daftar diubah langsung. */
    public function updatedItemDipilih($value, $key)
    {
        [$i, $kolom] = array_pad(explode('.', (string) $key), 2, null);
        if ($kolom !== 'kuantitas' || ! isset($this->itemDipilih[$i])) {
            return;
        }

        $this->resetValidation("itemDipilih.{$i}.kuantitas");
        $barang = $this->saldoTersedia()->get((int) $this->itemDipilih[$i]['barangId']);
        $qty = (float) $value;

        if ($qty <= 0) {
            $this->addError("itemDipilih.{$i}.kuantitas", 'Kuantitas harus lebih dari 0.');
        } elseif ($qty > ($barang->qty ?? 0)) {
            $this->addError("itemDipilih.{$i}.kuantitas", "Melebihi saldo ({$this->angka($barang->qty ?? 0)}).");
        }

        $this->itemDipilih[$i]['subtotal'] = max($qty, 0) * (float) $this->itemDipilih[$i]['harga'];
    }

    public function tambahItemKeStaging()
    {
        $this->validate([
            'barangId' => 'required|exists:barang,id',
            'kuantitasBaru' => 'required|numeric|min:0.01',
            'hargaBaru' => 'required|numeric|min:0',
        ]);

        if (collect($this->itemDipilih)->pluck('barangId')->contains((int) $this->barangId)) {
            $this->addError('barangId', 'Barang ini sudah ada di daftar. Ubah jumlahnya di daftar.');
            return;
        }

        $barang = $this->saldoTersedia()->get((int) $this->barangId);
        $kuantitas = (float) $this->kuantitasBaru;

        if (! $barang || $kuantitas > $barang->qty) {
            $this->addError('kuantitasBaru', "Melebihi saldo ({$this->angka($barang->qty ?? 0)} " . ($barang->satuan ?? '') . ').');
            return;
        }

        $harga = (float) $this->hargaBaru;

        $this->itemDipilih[] = [
            'barangId' => $barang->barang_id,
            'nama' => $barang->nama,
            'satuan' => $barang->satuan,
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

    /** Operator tidak boleh menggeser OPD/UPT lewat URL. */
    private function kunciScope(): void
    {
        $user = auth()->user();
        if (! $user->isSuperAdmin() && ! $user->isAdmin()) {
            $this->opdId = $user->pegawai?->opd_id;
            $this->unitKerjaId = $user->unitKerjaScopeId();
        }
    }

    /** Alasan transaksi yang sudah memotong stok tidak boleh diubah/dihapus. */
    private function alasanKunci(PemakaianBarang $trx): ?string
    {
        if ($trx->status !== 'terverifikasi' || ! $trx->diverifikasi_pada) {
            return null;
        }
        if ($trx->diverifikasi_pada->year < (int) now()->format('Y')) {
            return 'Transaksi tahun sebelumnya sudah masuk laporan tahunan.';
        }
        $sudahOpname = StokOpnameFisik::where('opd_id', $trx->opd_id)->where('unit_kerja_id', $trx->unit_kerja_id)
            ->where('status', 'tutup')->where('diselesaikan_pada', '>=', $trx->diverifikasi_pada)->exists();

        return $sudahOpname ? 'Sudah diperhitungkan dalam Stok Opname yang selesai.' : null;
    }

    /** Kembalikan stok yang dipotong transaksi ini (dipanggil di dalam transaksi DB). */
    private function kembalikanStok(PemakaianBarang $trx): void
    {
        foreach ($trx->item()->with('barang.jenisBarang')->get() as $it) {
            StokOpname::koreksiKeluar(
                $trx->diverifikasi_pada->year, $trx->diverifikasi_pada->month, $trx->opd_id, $trx->unit_kerja_id,
                $it->barang, -(float) $it->kuantitas, -(float) $it->subtotal, (float) $it->harga_satuan, auth()->id(),
            );
        }
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->editId ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }
        $this->kunciScope();

        $this->resetValidation();
        $this->validate([
            'ruanganId' => 'required|exists:ruangan,id',
            'penerimaId' => 'required|exists:pegawai,id,deleted_at,NULL',
            'noDokumen' => 'nullable|string|max:100',
            'tglDokumen' => 'nullable|date',
        ]);

        if (empty($this->itemDipilih)) {
            $this->addError('daftarBarang', 'Tambahkan minimal 1 barang.');
            return;
        }

        $data = [
            'opd_id' => $this->opdId,
            'unit_kerja_id' => $this->unitKerjaId,
            'ruangan_id' => $this->ruanganId,
            'no_dokumen' => $this->noDokumen,
            'tgl_dokumen' => $this->tglDokumen ?: null,
            'penerima_id' => $this->penerimaId,
            'keterangan' => $this->keterangan,
        ];

        $item = null;

        try {
            DB::transaction(function () use ($data, &$item) {
                // Kunci baris stok OPD/UPT ini supaya dua operator tak memakai saldo yang sama.
                StokOpname::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->lockForUpdate()->get();

                if ($this->editId) {
                    $item = PemakaianBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->lockForUpdate()->find($this->editId);
                    if (! $item) {
                        throw new \DomainException('Data tidak ditemukan.');
                    }
                    if ($alasan = $this->alasanKunci($item)) {
                        throw new \DomainException($alasan);
                    }
                }

                // Saldo dihitung SEBELUM stok lama dikembalikan (sudah termasuk jumlah lama).
                $saldo = $this->saldoTersedia();
                foreach ($this->itemDipilih as $b) {
                    $qty = (float) $b['kuantitas'];
                    $tersedia = $saldo->get((int) $b['barangId'])?->qty ?? 0;
                    if ($qty <= 0 || $qty > $tersedia) {
                        throw new \DomainException("Jumlah {$b['nama']} harus di atas 0 dan tidak melebihi saldo ({$this->angka($tersedia)} {$b['satuan']}).");
                    }
                }

                $waktu = now();
                if ($item && $item->status === 'terverifikasi') {
                    $this->kembalikanStok($item);
                    $waktu = $item->diverifikasi_pada;
                }

                $data['total_nilai'] = collect($this->itemDipilih)->sum(fn ($b) => (float) $b['kuantitas'] * (float) $b['harga']);
                $data['status'] = 'terverifikasi';
                $data['diverifikasi_oleh'] = auth()->id();
                $data['diverifikasi_pada'] = $waktu;

                if ($item) {
                    $item->update($data);
                    ItemPemakaianBarang::where('pemakaian_id', $item->id)->delete();
                } else {
                    $data['dibuat_oleh'] = auth()->id();
                    $item = $this->simpanBaruDenganRetryNoTransaksi($data);
                }

                $barang = Barang::with('jenisBarang')->findMany(collect($this->itemDipilih)->pluck('barangId'))->keyBy('id');
                foreach ($this->itemDipilih as $b) {
                    $qty = (float) $b['kuantitas'];
                    $subtotal = $qty * (float) $b['harga'];
                    ItemPemakaianBarang::create([
                        'pemakaian_id' => $item->id,
                        'barang_id' => $b['barangId'],
                        'kuantitas' => $qty,
                        'harga_satuan' => $b['harga'],
                        'subtotal' => $subtotal,
                    ]);
                    StokOpname::koreksiKeluar(
                        $waktu->year, $waktu->month, (int) $this->opdId, $this->unitKerjaId ? (int) $this->unitKerjaId : null,
                        $barang[$b['barangId']], $qty, $subtotal, (float) $b['harga'], auth()->id(),
                    );
                }
            });
        } catch (\DomainException $e) {
            $this->addError('daftarBarang', $e->getMessage());
            return;
        }

        $nilai = 'Rp ' . number_format($item->total_nilai, 0, ',', '.');
        UserActivityLogger::log(
            $this->editId ? 'ubah' : 'tambah', 'persediaan', 'pemakaian-barang',
            ($this->editId ? 'Mengubah' : 'Membuat') . " Pemakaian Barang {$item->no_transaksi} ke {$item->ruangan?->nama}, nilai {$nilai} -- stok gudang disesuaikan",
            'PemakaianBarang', $item->id, $item->no_transaksi,
            null, ['No Transaksi' => $item->no_transaksi, 'Nilai' => $nilai],
        );

        session()->flash('success', "Pemakaian Barang {$item->no_transaksi} disimpan. Saldo stok sudah diperbarui.");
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
        $terakhir = PemakaianBarang::where('opd_id', $this->opdId)->where('no_transaksi', 'like', "{$this->tahunAnggaran}.{$kodeOpd}.PK.%")->max('no_transaksi');
        $urutan = (int) substr((string) $terakhir, -4) + 1;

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
        $this->tambahBarangOpen = true;
        $this->resetSubFormBarang();
    }

    // ─── Hapus (stok dikembalikan) ────────────────────────────────────────

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }
        $this->kunciScope();

        $item = PemakaianBarang::where('opd_id', $this->opdId)->where('unit_kerja_id', $this->unitKerjaId)->find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }
        if ($alasan = $this->alasanKunci($item)) {
            session()->flash('error', $alasan);
            return;
        }

        $noTransaksi = $item->no_transaksi;
        DB::transaction(function () use ($item) {
            StokOpname::where('opd_id', $item->opd_id)->where('unit_kerja_id', $item->unit_kerja_id)->lockForUpdate()->get();
            if ($item->status === 'terverifikasi') {
                $this->kembalikanStok($item);
            }
            $item->delete(); // item ikut kehapus (cascadeOnDelete)
        });

        UserActivityLogger::log(
            'hapus', 'persediaan', 'pemakaian-barang',
            "Menghapus Pemakaian Barang {$noTransaksi} -- stok dikembalikan",
            'PemakaianBarang', $id, $noTransaksi,
            ['No Transaksi' => $noTransaksi], null,
        );

        session()->flash('success', "Pemakaian Barang {$noTransaksi} dihapus. Stok dikembalikan.");
    }
}
