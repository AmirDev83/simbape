<?php

namespace App\Support;

use App\Models\PesananBarang;

/** Daftar dokumen cetak Pengadaan dan tahap mulai tersedianya. */
class DokumenPengadaan
{
    /** kode => [judul, tahap minimal] -- urutan = urutan di file gabungan. */
    const DAFTAR = [
        'surat-pesanan' => ['Surat Pesanan', 'dipesan'],
        'surat-rekanan' => ['Surat Pernyataan Rekanan', 'rekanan'],
        'surat-pembelian' => ['Surat Pembelian', 'pembelian'],
        'surat-tugas' => ['Surat Tugas Pemeriksaan', 'surat_tugas'],
        'bap-hasil' => ['BA Penerimaan Hasil Pekerjaan', 'bap_hasil'],
        'surat-tugas-penyerahan' => ['Surat Tugas Penyerahan', 'bap_hasil'],
        'bap-serah-terima' => ['BA Serah Terima Barang', 'bap_serah_terima'],
        'bap-penyerahan' => ['BA Penyerahan Barang', 'selesai'],
        // Kwitansi di luar urutan tahap; No BKU opsional (diisi keuangan).
        'kwitansi' => ['Kwitansi', null],
    ];

    public static function tersedia(PesananBarang $pesanan, string $kode): bool
    {
        if ($kode === 'kwitansi') {
            return $pesanan->status !== 'dibatalkan';
        }

        $urutan = PesananBarang::STATUS_URUTAN;
        $sekarang = array_search($pesanan->status, $urutan, true);

        return $sekarang !== false && $sekarang >= array_search(self::DAFTAR[$kode][1], $urutan, true);
    }

    public static function terbilang(int $n): string
    {
        $angka = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        return trim(match (true) {
            $n < 12 => $angka[$n],
            $n < 20 => self::terbilang($n - 10) . ' belas',
            $n < 100 => self::terbilang(intdiv($n, 10)) . ' puluh ' . self::terbilang($n % 10),
            $n < 200 => 'seratus ' . self::terbilang($n - 100),
            $n < 1000 => self::terbilang(intdiv($n, 100)) . ' ratus ' . self::terbilang($n % 100),
            $n < 2000 => 'seribu ' . self::terbilang($n - 1000),
            $n < 1000000 => self::terbilang(intdiv($n, 1000)) . ' ribu ' . self::terbilang($n % 1000),
            default => self::terbilang(intdiv($n, 1000000)) . ' juta ' . self::terbilang($n % 1000000),
        });
    }
}
