<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ringkasan saldo persediaan per (tahun_anggaran, bulan, opd_id,
 * unit_kerja_id, barang_id) -- BUKAN log transaksi (1 baris = 1 saldo
 * berjalan bulan itu, `qty_masuk`/`qty_keluar` adalah TOTAL periode,
 * bukan per transaksi). Tabelnya sudah ada dari migrasi bootstrap awal
 * proyek, tapi TIDAK PERNAH punya model/kode aplikasi apa pun sampai
 * `Persediaan\Pengadaan\Index` (2026-08-14) jadi PENULIS PERTAMA --
 * BAP Penyerahan Barang (tahap 7 Order Barang) meng-upsert baris di sini
 * (`qty_masuk`/`nilai_masuk` bertambah), sesuai keputusan user (BAP
 * Penyerahan WAJIB menambah stok_opname, ini titik resmi barang masuk
 * gudang lewat jalur Pengadaan).
 *
 * `qty_akhir`/`nilai_akhir` SENGAJA kolom fisik (bukan accessor) --
 * konsisten dgn desain awal tabel ini (FSD §6.5), dihitung ulang manual
 * tiap kali `qty_awal`/`qty_masuk`/`qty_keluar` berubah (lihat
 * `Persediaan\Pengadaan\Index::tambahKeStokOpname()`), BUKAN dibaca live
 * -- kalau nanti modul Operasional (Penerimaan/Pengeluaran) dibangun,
 * WAJIB ikut pola upsert+recompute yang sama di titik verifikasinya
 * masing-masing, jangan desain ulang.
 */
class StokOpname extends Model
{
    protected $table = 'stok_opname';

    protected $fillable = [
        'no_dokumen', 'tgl_dokumen', 'tahun_anggaran', 'bulan',
        'opd_id', 'unit_kerja_id', 'barang_id', 'nama_barang', 'satuan', 'jenis_barang',
        'harga_satuan', 'qty_awal', 'nilai_awal', 'qty_masuk', 'nilai_masuk',
        'qty_keluar', 'nilai_keluar', 'qty_akhir', 'nilai_akhir',
        'diposting_oleh', 'diposting_pada',
    ];

    protected function casts(): array
    {
        return [
            'tgl_dokumen' => 'date',
            'diposting_pada' => 'datetime',
        ];
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'opd_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function diposting(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diposting_oleh');
    }

    /**
     * Upsert 1 baris mutasi (masuk ATAU keluar) ke bulan berjalan, DENGAN
     * carry-forward `qty_awal`/`nilai_awal` dari bulan sebelumnya kalau
     * baris bulan ini belum ada. Dipakai bareng oleh Pengadaan (masuk),
     * Penerimaan Hibah (masuk), dan Pemakaian Barang (keluar) -- SATU
     * sumber logic, jangan duplikasi manual lagi per modul.
     *
     * ⚠️ Bug nyata diperbaiki 2026-08-15 (ditemukan saat bangun Pemakaian):
     * versi lama (`tambahKeStokOpname()` yang dulu diduplikasi persis di
     * `Pengadaan\Index` & `PenerimaanHibah\Index`) SELALU set `qty_awal=0`
     * kalau baris bulan itu belum ada -- benar SELAMA transaksi masuk+keluar
     * kejadian di bulan yang sama (kebetulan semua data uji sebelumnya
     * begitu), tapi begitu ada transaksi KELUAR di bulan yang berbeda dari
     * transaksi MASUK sebelumnya (baru mungkin terjadi mulai Pemakaian
     * dibangun), baris bulan baru itu mulai dari 0 lagi -- `qty_akhir` bisa
     * NEGATIF padahal stok fisik sebenarnya masih positif. Diperbaiki DI
     * SINI (dipakai ulang oleh Pengadaan & Penerimaan Hibah juga, method
     * lokal mereka dihapus) supaya 1 titik kebenaran, bukan patch lokal.
     */
    public static function upsertMutasi(
        int $tahun,
        int $bulan,
        int $opdId,
        ?int $unitKerjaId,
        int $barangId,
        string $arah, // 'masuk' | 'keluar'
        float $kuantitas,
        float $nilai,
        ?string $namaBarang,
        ?string $satuan,
        ?string $jenisBarang,
        float $hargaSatuan,
        int $userId,
    ): self {
        $stok = self::firstOrNew([
            'tahun_anggaran' => $tahun,
            'bulan' => $bulan,
            'opd_id' => $opdId,
            'unit_kerja_id' => $unitKerjaId,
            'barang_id' => $barangId,
        ]);

        if (! $stok->exists) {
            $periodeSebelumnya = self::where('opd_id', $opdId)
                ->where('unit_kerja_id', $unitKerjaId)
                ->where('barang_id', $barangId)
                ->where(function ($q) use ($tahun, $bulan) {
                    $q->where('tahun_anggaran', '<', $tahun)
                        ->orWhere(fn ($q2) => $q2->where('tahun_anggaran', $tahun)->where('bulan', '<', $bulan));
                })
                ->orderByDesc('tahun_anggaran')->orderByDesc('bulan')
                ->first();

            $stok->qty_awal = $periodeSebelumnya->qty_akhir ?? 0;
            $stok->nilai_awal = $periodeSebelumnya->nilai_akhir ?? 0;
            $stok->qty_masuk = 0;
            $stok->nilai_masuk = 0;
            $stok->qty_keluar = 0;
            $stok->nilai_keluar = 0;
        }

        $stok->nama_barang = $namaBarang;
        $stok->satuan = $satuan;
        $stok->harga_satuan = $hargaSatuan;
        $stok->jenis_barang = $jenisBarang;

        if ($arah === 'masuk') {
            $stok->qty_masuk += $kuantitas;
            $stok->nilai_masuk += $nilai;
        } else {
            $stok->qty_keluar += $kuantitas;
            $stok->nilai_keluar += $nilai;
        }

        $stok->qty_akhir = $stok->qty_awal + $stok->qty_masuk - $stok->qty_keluar;
        $stok->nilai_akhir = $stok->nilai_awal + $stok->nilai_masuk - $stok->nilai_keluar;
        $stok->diposting_oleh = $userId;
        $stok->diposting_pada = now();
        $stok->save();

        return $stok;
    }

    /**
     * Koreksi mutasi KELUAR pada bulan tertentu ($kuantitas/$nilai negatif =
     * barang dikembalikan), lalu rantai saldo bulan-bulan SESUDAHNYA dihitung
     * ulang supaya saldo awalnya ikut benar.
     */
    public static function koreksiKeluar(int $tahun, int $bulan, int $opdId, ?int $unitKerjaId, Barang $barang, float $kuantitas, float $nilai, float $hargaSatuan, int $userId): void
    {
        self::upsertMutasi(
            $tahun, $bulan, $opdId, $unitKerjaId, $barang->id, 'keluar', $kuantitas, $nilai,
            $barang->nama, $barang->satuan, $barang->jenisBarang?->nama, $hargaSatuan, $userId,
        );

        $sebelum = null;
        $rows = self::where('opd_id', $opdId)->where('unit_kerja_id', $unitKerjaId)->where('barang_id', $barang->id)
            ->orderBy('tahun_anggaran')->orderBy('bulan')->get();

        foreach ($rows as $row) {
            if ($sebelum && sprintf('%04d%02d', $row->tahun_anggaran, $row->bulan) > sprintf('%04d%02d', $tahun, $bulan)) {
                $row->qty_awal = $sebelum->qty_akhir;
                $row->nilai_awal = $sebelum->nilai_akhir;
                $row->qty_akhir = $row->qty_awal + $row->qty_masuk - $row->qty_keluar;
                $row->nilai_akhir = $row->nilai_awal + $row->nilai_masuk - $row->nilai_keluar;
                $row->save();
            }
            $sebelum = $row;
        }
    }

    /**
     * Stok TERKINI per barang di 1 OPD/UPT -- baris (tahun,bulan) TERAKHIR
     * per barang_id (bukan SUM semua baris, krn `qty_akhir` per baris sudah
     * saldo berjalan berkat carry-forward `upsertMutasi()` di atas). Dipakai
     * utk picker barang Pemakaian (filter stok>0) & laporan Stok Opname.
     */
    public static function stokTerkini(int $opdId, ?int $unitKerjaId)
    {
        return self::where('opd_id', $opdId)
            ->where('unit_kerja_id', $unitKerjaId)
            ->get()
            ->groupBy('barang_id')
            ->map(function ($rows) {
                return $rows->sortByDesc(fn ($r) => sprintf('%04d%02d', $r->tahun_anggaran, $r->bulan))->first();
            })
            ->values();
    }

    /**
     * Barang + saldo (baris bulan TERAKHIR) yg PUNYA transaksi PADA tahun
     * itu SPESIFIK (bukan lintas tahun spt `stokTerkini()`) -- dipakai utk
     * populate grid Stok Opname (dikonfirmasi user 2026-08-15: barang yg
     * tampil = yg py transaksi TAHUN yg sedang di-opname, bukan semua
     * master barang/bukan seluruh histori. Barang yg gak pernah
     * bertransaksi tahun itu otomatis TIDAK muncul, krn baris `stok_opname`
     * cuma tercipta lazy tiap ada mutasi).
     */
    public static function stokUntukTahun(int $opdId, ?int $unitKerjaId, int $tahun)
    {
        return self::where('opd_id', $opdId)
            ->where('unit_kerja_id', $unitKerjaId)
            ->where('tahun_anggaran', $tahun)
            ->get()
            ->groupBy('barang_id')
            ->map(fn ($rows) => $rows->sortByDesc('bulan')->first())
            ->values();
    }

    /**
     * Laporan Persediaan (Mutasi Tahunan) -- 1 baris per barang: Saldo Awal
     * (baris bulan PALING AWAL yg py transaksi tahun itu, `qty_awal`-nya
     * sudah benar berkat carry-forward `upsertMutasi()`) -> Masuk setahun
     * (SUM semua bulan) -> Keluar setahun (SUM semua bulan) -> Saldo Akhir
     * (baris bulan PALING AKHIR yg py transaksi tahun itu). Format identik
     * `docs/LAPORAN PERSEDIAAN .xlsx` -- lihat memory session
     * "laporan-persediaan-design" utk pemetaan kolom lengkap, JANGAN ubah
     * logic ini tanpa buka ulang file Excel-nya.
     */
    public static function laporanMutasiTahunan(int $opdId, ?int $unitKerjaId, int $tahun)
    {
        return self::where('opd_id', $opdId)
            ->where('unit_kerja_id', $unitKerjaId)
            ->where('tahun_anggaran', $tahun)
            ->get()
            ->groupBy('barang_id')
            ->map(function ($rows) {
                $rows = $rows->sortBy('bulan');
                $awal = $rows->first();
                $akhir = $rows->last();
                $qtyMasuk = (float) $rows->sum('qty_masuk');
                $nilaiMasuk = (float) $rows->sum('nilai_masuk');
                $qtyKeluar = (float) $rows->sum('qty_keluar');
                $nilaiKeluar = (float) $rows->sum('nilai_keluar');

                return (object) [
                    'barang_id' => $awal->barang_id,
                    'nama_barang' => $awal->nama_barang,
                    'satuan' => $awal->satuan,
                    'qty_awal' => (float) $awal->qty_awal,
                    'nilai_awal' => (float) $awal->nilai_awal,
                    'harga_awal' => $awal->qty_awal > 0 ? $awal->nilai_awal / $awal->qty_awal : (float) $awal->harga_satuan,
                    'qty_masuk' => $qtyMasuk,
                    'nilai_masuk' => $nilaiMasuk,
                    'harga_masuk' => $qtyMasuk > 0 ? $nilaiMasuk / $qtyMasuk : 0,
                    'qty_keluar' => $qtyKeluar,
                    'nilai_keluar' => $nilaiKeluar,
                    'harga_keluar' => $qtyKeluar > 0 ? $nilaiKeluar / $qtyKeluar : 0,
                    'qty_akhir' => (float) $akhir->qty_akhir,
                    'nilai_akhir' => (float) $akhir->nilai_akhir,
                    'harga_akhir' => $akhir->qty_akhir > 0 ? $akhir->nilai_akhir / $akhir->qty_akhir : (float) $akhir->harga_satuan,
                ];
            })
            ->sortBy('nama_barang')
            ->values();
    }
}
