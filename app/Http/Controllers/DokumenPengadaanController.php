<?php

namespace App\Http\Controllers;

use App\Models\KopSurat;
use App\Services\KopSuratService;
use App\Models\DataPengurusPekerjaan;
use App\Models\PesananBarang;
use App\Services\UserActivityLogger;
use App\Support\DokumenPengadaan;
use App\Support\PenandaTangan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

/**
 * Cetak dokumen Pengadaan (PDF), satuan atau gabungan ('semua'). Kop surat
 * TIDAK dicetak -- hanya disediakan ruang kosong di atas (kertas berkop).
 */
class DokumenPengadaanController extends Controller
{
    public function __invoke(int $id, string $dokumen)
    {
        $pengguna = auth()->user();
        abort_unless($this->bolehLihatPengadaan(), 403, 'Anda tidak memiliki izin melihat Pengadaan.');

        // OPD hanya data level-OPD, UPT hanya UPT-nya sendiri.
        $pesanan = $pengguna->applyScope(PesananBarang::sesuaiPptk(), 'opd_id', 'unit_kerja_id')
            ->with(['opd', 'unitKerja', 'rekanan', 'pptk', 'item.barang', 'panitiaPph.anggota.pegawai', 'rencanaAnggaran.subKegiatan.kegiatan.program', 'rencanaAnggaran.kodeAnggaran'])
            ->findOrFail($id);
        abort_if($pesanan->status === 'dibatalkan', 404, 'Order ini sudah dibatalkan.');

        $daftar = $dokumen === 'semua' ? array_keys(DokumenPengadaan::DAFTAR) : [$dokumen];
        abort_unless(array_diff($daftar, array_keys(DokumenPengadaan::DAFTAR)) === [], 404);
        $daftar = array_values(array_filter($daftar, fn ($k) => DokumenPengadaan::tersedia($pesanan, $k)));
        abort_if($daftar === [], 404, 'Tahap untuk dokumen ini belum diproses.');

        $judul = $dokumen === 'semua' ? 'Dokumen Pengadaan' : DokumenPengadaan::DAFTAR[$dokumen][0];
        UserActivityLogger::log('unduh', 'persediaan', 'pengadaan', "Mencetak {$judul} order {$pesanan->no_pesanan}", 'PesananBarang', $pesanan->id, $pesanan->no_order);

        return Pdf::loadView('cetak.pengadaan', $this->data($pesanan) + ['daftar' => $daftar, 'judul' => $judul])
            ->setPaper(...($daftar === ['kwitansi'] ? ['a5', 'landscape'] : ['a4']))->stream(str_replace(' ', '-', $judul) . "-{$pesanan->no_order}.pdf");
    }

    private function data(PesananBarang $pesanan): array
    {
        $namaUnit = $pesanan->unitKerja?->nama ?? $pesanan->opd->nama;
        $upt = (bool) $pesanan->unit_kerja_id;

        // Order selesai memakai salinan penanda tangan saat itu (lihat PenandaTangan).
        $ttd = json_decode(json_encode(PenandaTangan::untuk($pesanan)));
        $pa = $ttd->pa;
        $pb = $ttd->pb;

        // Tanpa kop unggahan, cetakan hanya menyisakan ruang. UPT tidak memakai kop OPD.
        $kop = KopSurat::untuk($pesanan->opd_id, $pesanan->unit_kerja_id);

        return [
            'kopGambar' => KopSuratService::dataUri($kop),
            'kopLebar' => $kop ? min(174, (float) $kop->lebar_mm) : null,
            'pesanan' => $pesanan,
            'namaUnit' => $namaUnit,
            'tempat' => 'Gunungtua',
            'tahun' => $pesanan->rencanaAnggaran?->tahun_anggaran ?? $pesanan->tgl_pesanan?->format('Y'),
            'pa' => $pa,
            // Penanda tangan kwitansi: Data Pejabat OPD/UPT ini.
            'pejabat' => (object) ['pimpinan' => $ttd->pimpinan, 'bendahara' => $ttd->bendahara, 'bendahara_jabatan' => $ttd->bendahara?->jabatan],
            'panitia' => $ttd->panitia ?? [],
            'judulPa' => $this->judulPejabat($pa?->nama_jabatan ?: DataPengurusPekerjaan::jabatanBawaan('pengguna_anggaran', $namaUnit, $upt)),
            'selakuPa' => $pa?->jabatan === 'kuasa_pengguna_anggaran' || (! $pa && $upt) ? 'Kuasa Pengguna Anggaran' : 'Pengguna Anggaran',
            'pb' => $pb,
            'jabatanPb' => $pb?->nama_jabatan ?: DataPengurusPekerjaan::jabatanBawaan('pengurus_barang', $namaUnit, $upt),
            'jabatanPptk' => $ttd->pptk?->nama_jabatan ?: 'PPTK',
        ];
    }

    /** Huruf besar, kecuali awalan Plt./Plh. seperti pada surat resmi. */
    private function judulPejabat(string $judul): string
    {
        if (preg_match('/^(plt|plh)\b\.?\s*(.*)$/iu', $judul, $m)) {
            return ucfirst(strtolower($m[1])) . '. ' . mb_strtoupper($m[2]);
        }

        return mb_strtoupper($judul);
    }

    private function bolehLihatPengadaan(): bool
    {
        $pengguna = auth()->user();
        if ($pengguna->isSuperAdmin()) {
            return true;
        }

        return (bool) DB::table('level_menu')->join('menu', 'menu.id', '=', 'level_menu.menu_id')
            ->where('level_menu.level_id', $pengguna->level_id)
            ->where('menu.nama_rute', 'persediaan.pengadaan.index')
            ->value('boleh_lihat');
    }
}
