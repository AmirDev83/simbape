<?php

namespace App\Support;

use App\Models\FormatNomor;
use App\Models\PesananBarang;

/**
 * Saran nomor dokumen Pengadaan. Format bisa diatur per OPD/UPT (menu Kop Surat
 * Instansi); bawaannya mengikuti contoh resmi (docs/simbape/report).
 *   {N} = nomor urut 4 angka, {M} = bulan romawi, {Y} = tahun.
 * Satu pesanan memakai SATU nomor urut untuk semua dokumennya; Surat Tugas
 * punya urutan sendiri. Hanya saran: user boleh menggantinya (mis. nomor dari
 * Srikandi), dan urutan berikutnya melanjutkan angka yang sudah diketik.
 * Urutan per OPD/UPT per tahun tanggal pesanan.
 */
class NomorDokumen
{
    /** tahap => [nama dokumen, format bawaan] */
    public const DOKUMEN = [
        'dipesan' => ['Surat Pesanan', '020/SP/{N}/{Y}'],
        'rekanan' => ['Surat Rekanan (SPMK)', '020/SPMK/{N}/{Y}'],
        'pembelian' => ['Surat Pembelian', '020/S.PEM/{N}/{Y}'],
        'surat_tugas' => ['Surat Tugas', '700/ST/{N}/{Y}'],
        'bap_hasil' => ['BAP Penerimaan Hasil Pekerjaan', '020/BAPHP/{N}/{Y}'],
        'bap_serah_terima' => ['BAP Serah Terima Barang', '020/BASTB/{N}/{Y}'],
        'selesai' => ['BAP Penyerahan Barang', '020/BAPEB/{N}/{Y}'],
    ];

    /** kolom => tahap pemilik formatnya */
    private const KOLOM_PESANAN = [
        'no_pesanan' => 'dipesan', 'no_spmk' => 'rekanan', 'no_pembelian' => 'pembelian',
        'no_baphp' => 'bap_hasil', 'no_bastb' => 'bap_serah_terima', 'no_bapeb' => 'selesai',
    ];

    private const KOLOM_TUGAS = ['no_surat_tugas' => 'surat_tugas', 'no_surat_tugas_penyerahan' => 'surat_tugas'];

    private const ROMAWI = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /** Format yang berlaku untuk OPD/UPT ini. @return array<string,string> */
    public static function format(int $opdId, ?int $unitKerjaId): array
    {
        return array_merge(
            array_map(fn ($d) => $d[1], self::DOKUMEN),
            FormatNomor::untuk($opdId, $unitKerjaId)?->format ?? [],
        );
    }

    public static function susun(string $format, int $urut, string $tahun): string
    {
        return strtr($format, ['{N}' => sprintf('%04d', $urut), '{M}' => self::ROMAWI[(int) date('n')], '{Y}' => $tahun]);
    }

    public static function pesananBaru(int $opdId, ?int $unitKerjaId, string $tahun): string
    {
        return self::susun(self::format($opdId, $unitKerjaId)['dipesan'], self::urutPesananBerikut($opdId, $unitKerjaId, $tahun), $tahun);
    }

    /** Nomor untuk tahap lanjutan sebuah pesanan: memakai nomor urut pesanannya. */
    public static function tahap(PesananBarang $pesanan, string $tahap): string
    {
        if ($tahap === 'surat_tugas') {
            return self::suratTugas($pesanan);
        }

        $tahun = self::tahun($pesanan);
        $format = self::format($pesanan->opd_id, $pesanan->unit_kerja_id);
        foreach (self::KOLOM_PESANAN as $kolom => $pemilik) {
            if ($urut = self::urai((string) $pesanan->$kolom, $format[$pemilik])) {
                return self::susun($format[$tahap], $urut, $tahun);
            }
        }

        // Pesanan lama dengan nomor bebas: ambil urutan berikutnya.
        return self::susun($format[$tahap], self::urutPesananBerikut($pesanan->opd_id, $pesanan->unit_kerja_id, $tahun), $tahun);
    }

    /** Surat Tugas berikutnya (pemeriksaan maupun penyerahan). */
    public static function suratTugas(PesananBarang $pesanan): string
    {
        $tahun = self::tahun($pesanan);
        $opdId = $pesanan->opd_id;
        $unitKerjaId = $pesanan->unit_kerja_id;
        $urut = self::urutTugasBerikut($opdId, $unitKerjaId, $tahun);

        return self::susun(self::format($opdId, $unitKerjaId)['surat_tugas'], $urut, $tahun);
    }

    public static function urutPesananBerikut(int $opdId, ?int $unitKerjaId, string $tahun): int
    {
        return max(self::terakhir($opdId, $unitKerjaId, $tahun, self::KOLOM_PESANAN) + 1, self::awal($opdId, $unitKerjaId, $tahun, 'urut_pesanan'));
    }

    public static function urutTugasBerikut(int $opdId, ?int $unitKerjaId, string $tahun): int
    {
        return max(self::terakhir($opdId, $unitKerjaId, $tahun, self::KOLOM_TUGAS) + 1, self::awal($opdId, $unitKerjaId, $tahun, 'urut_tugas'));
    }

    private static function awal(int $opdId, ?int $unitKerjaId, string $tahun, string $kolom): int
    {
        $atur = FormatNomor::untuk($opdId, $unitKerjaId);

        return $atur && (string) $atur->tahun_urut === $tahun ? (int) $atur->$kolom : 0;
    }

    /** Nomor urut di dalam sebuah nomor yang sesuai format (tahun apa pun bila $tahun null). */
    private static function urai(string $nomor, string $format, ?string $tahun = null): ?int
    {
        $pola = strtr(preg_quote($format, '#'), [
            '\{N\}' => '(\d+)', '\{M\}' => '[IVX]+', '\{Y\}' => $tahun ?? '\d{4}',
        ]);

        return preg_match("#^{$pola}$#", $nomor, $m) ? (int) $m[1] : null;
    }

    private static function tahun(PesananBarang $pesanan): string
    {
        return $pesanan->tgl_pesanan?->format('Y') ?? date('Y');
    }

    /**
     * Pesanan lain di OPD/UPT & tahun yang sama sudah memakai nomor ini? Order
     * batal ikut dihitung. OPD lain boleh bernomor sama (buku agenda terpisah).
     */
    public static function terpakai(string $kolom, string $nomor, int $opdId, ?int $unitKerjaId, string $tahun, ?int $kecualiId = null): bool
    {
        // Surat Tugas pemeriksaan & penyerahan berbagi satu urutan.
        $daftar = isset(self::KOLOM_TUGAS[$kolom]) ? array_keys(self::KOLOM_TUGAS) : [$kolom];

        return PesananBarang::where('opd_id', $opdId)->where('unit_kerja_id', $unitKerjaId)
            ->whereYear('tgl_pesanan', $tahun)
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->where(function ($q) use ($daftar, $nomor) {
                foreach ($daftar as $k) {
                    $q->orWhere($k, trim($nomor));
                }
            })
            ->exists();
    }

    /** Angka urut tertinggi yang sudah dipakai, termasuk order batal supaya tidak terpakai ulang. */
    private static function terakhir(int $opdId, ?int $unitKerjaId, string $tahun, array $kolom): int
    {
        $format = self::format($opdId, $unitKerjaId);
        $maks = 0;

        PesananBarang::where('opd_id', $opdId)->where('unit_kerja_id', $unitKerjaId)->get(array_keys($kolom))
            ->each(function ($baris) use ($kolom, $format, $tahun, &$maks) {
                foreach ($kolom as $k => $tahap) {
                    $maks = max($maks, (int) self::urai((string) $baris->$k, $format[$tahap], $tahun));
                }
            });

        return $maks;
    }
}
