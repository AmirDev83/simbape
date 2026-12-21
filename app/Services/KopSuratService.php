<?php

namespace App\Services;

use App\Models\KopSurat;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Kop surat = file Word berisi kop saja, 1 halaman. LibreOffice dipakai sekali
 * saat unggah: menghitung halaman (lewat PDF), lalu membuat gambar PNG yang
 * dipotong rapat ke isinya. Pola gambar sama dengan KopGambar di siDoPerjadin.
 */
class KopSuratService
{
    private const LEBAR_PX = 1654; // A4 pada 200 dpi

    /** Kop yang lebih tinggi dari ini hampir pasti berisi surat, bukan kop saja. */
    private const TINGGI_MAKS_MM = 75;

    /**
     * Periksa lalu simpan kop milik OPD/UPT (menggantikan yang lama).
     *
     * @throws RuntimeException pesan penolakan yang ditampilkan ke pengguna
     */
    public function simpan(int $opdId, ?int $unitKerjaId, string $sumber, string $namaFile): KopSurat
    {
        $kerja = storage_path('app/tmp/kop-' . Str::random(12));
        if (! is_dir($kerja)) {
            mkdir($kerja, 0775, true);
        }

        try {
            $docx = "{$kerja}/kop.docx";
            copy($sumber, $docx);
            [$lebarHalaman, $tinggiHalaman] = $this->ukuranHalaman($docx);

            $pdf = $this->konversi($docx, $kerja, 'pdf', 'pdf');
            $halaman = preg_match_all('#/Type\s*/Page(?![a-zA-Z])#', (string) file_get_contents($pdf));
            if ($halaman > 1) {
                throw new RuntimeException("File ini {$halaman} halaman. Kop surat harus 1 halaman saja — hapus isi atau baris kosong berlebih, lalu unggah lagi.");
            }

            $tinggiPx = (int) round(self::LEBAR_PX * $tinggiHalaman / $lebarHalaman);
            $filter = 'png:writer_png_Export:{"PixelWidth":{"type":"long","value":"' . self::LEBAR_PX . '"},"PixelHeight":{"type":"long","value":"' . $tinggiPx . '"}}';
            [$gambar, $lebarPx, $potongPx] = $this->potong($this->konversi($docx, $kerja, $filter, 'png'), "{$kerja}/potong.png");

            // twip -> mm
            $mmPerPx = $lebarHalaman / 1440 * 25.4 / self::LEBAR_PX;
            if ($potongPx * $mmPerPx > self::TINGGI_MAKS_MM) {
                throw new RuntimeException('Isi file terlalu tinggi untuk sebuah kop (lebih dari ' . self::TINGGI_MAKS_MM / 10 . ' cm). Sisakan kop surat saja, lalu unggah lagi.');
            }

            $disk = Storage::disk('dokumen_internal');
            $acak = Str::random(40);
            $disk->put("kop/{$acak}.docx", file_get_contents($docx));
            $disk->put("kop/{$acak}.png", file_get_contents($gambar));

            $kop = KopSurat::untuk($opdId, $unitKerjaId) ?? new KopSurat(['opd_id' => $opdId, 'unit_kerja_id' => $unitKerjaId]);
            $lama = array_filter([$kop->path_word, $kop->path_gambar]);
            $kop->fill([
                'nama_file' => Str::limit($namaFile, 195, ''),
                'path_word' => "kop/{$acak}.docx",
                'path_gambar' => "kop/{$acak}.png",
                'lebar_mm' => round($lebarPx * $mmPerPx, 2),
            ])->save();
            $disk->delete($lama);

            return $kop;
        } finally {
            array_map('unlink', glob("{$kerja}/*") ?: []);
            @rmdir($kerja);
        }
    }

    public function hapus(KopSurat $kop): void
    {
        Storage::disk('dokumen_internal')->delete([$kop->path_word, $kop->path_gambar]);
        $kop->delete();
    }

    /** Gambar kop sebagai data URI (dipakai pratinjau dan DomPDF). */
    public static function dataUri(?KopSurat $kop): ?string
    {
        $isi = $kop ? Storage::disk('dokumen_internal')->get($kop->path_gambar) : null;

        return $isi ? 'data:image/png;base64,' . base64_encode($isi) : null;
    }

    /** @return array{0:int,1:int} lebar & tinggi halaman (twip), sekaligus memastikan ini docx. */
    private function ukuranHalaman(string $docx): array
    {
        $zip = new ZipArchive;
        $xml = $zip->open($docx) === true ? (string) $zip->getFromName('word/document.xml') : '';
        if ($xml === '') {
            throw new RuntimeException('File bukan dokumen Word (.docx) yang valid.');
        }
        $zip->close();

        if (preg_match_all('#<w:pgSz\b[^>]*>#', $xml, $m)) {
            $tag = end($m[0]);
            if (preg_match('#w:w="(\d+)"#', $tag, $w) && preg_match('#w:h="(\d+)"#', $tag, $h)) {
                return [(int) $w[1], (int) $h[1]];
            }
        }

        return [11906, 16838]; // A4
    }

    private function konversi(string $docx, string $kerja, string $filter, string $ekstensi): string
    {
        // HOME & profil harus bisa ditulis oleh user web server.
        $tmp = str_replace('\\', '/', storage_path('app/tmp'));
        putenv("HOME={$tmp}");
        $profil = 'file:///' . ltrim("{$tmp}/lo-profile", '/');

        exec(escapeshellarg(config('services.soffice.path')) . ' ' . escapeshellarg("-env:UserInstallation={$profil}")
            . ' --headless --convert-to ' . $this->kutip($filter) . ' --outdir ' . escapeshellarg($kerja) . ' ' . escapeshellarg($docx) . ' 2>&1', $keluaran);

        $hasil = "{$kerja}/kop.{$ekstensi}";
        if (! is_file($hasil)) {
            report(new RuntimeException('LibreOffice gagal: ' . implode(' ', $keluaran)));
            throw new RuntimeException('Kop belum bisa diproses: LibreOffice di server tidak berjalan. Hubungi administrator.');
        }

        return $hasil;
    }

    /** escapeshellarg di Windows membuang tanda kutip ganda, padahal filter PNG berupa JSON. */
    private function kutip(string $teks): string
    {
        return PHP_OS_FAMILY === 'Windows' ? '"' . str_replace('"', '\\"', $teks) . '"' : escapeshellarg($teks);
    }

    /** Potong ruang putih di sekeliling isi. @return array{0:string,1:int,2:int} path, lebar, tinggi */
    private function potong(string $png, string $tujuan): array
    {
        $im = imagecreatefrompng($png);
        $w = imagesx($im);
        $h = imagesy($im);
        [$atas, $bawah, $kiri, $kanan] = [$h, 0, $w, 0];
        for ($y = 0; $y < $h; $y += 2) {
            for ($x = 0; $x < $w; $x += 2) {
                $c = imagecolorsforindex($im, imagecolorat($im, $x, $y));
                if ($c['alpha'] < 100 && min($c['red'], $c['green'], $c['blue']) < 235) {
                    $atas = min($atas, $y);
                    $bawah = max($bawah, $y);
                    $kiri = min($kiri, $x);
                    $kanan = max($kanan, $x);
                }
            }
        }
        if ($bawah <= $atas || $kanan <= $kiri) {
            throw new RuntimeException('File ini kosong — tidak ada kop yang bisa dipakai.');
        }

        $m = 6;
        $x = max(0, $kiri - $m);
        $y = max(0, $atas - $m);
        $lebar = min($w - $x, $kanan - $kiri + 2 * $m);
        $tinggi = min($h - $y, $bawah - $atas + 2 * $m);

        // Latar putih penuh supaya DomPDF tidak perlu mengurus transparansi.
        $hasil = imagecreatetruecolor($lebar, $tinggi);
        imagefill($hasil, 0, 0, imagecolorallocate($hasil, 255, 255, 255));
        imagecopy($hasil, $im, 0, 0, $x, $y, $lebar, $tinggi);
        imagepng($hasil, $tujuan);

        return [$tujuan, $lebar, $tinggi];
    }
}
