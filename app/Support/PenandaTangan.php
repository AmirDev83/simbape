<?php

namespace App\Support;

use App\Models\DataPejabat;
use App\Models\DataPengurusPekerjaan;
use App\Models\PesananBarang;

/**
 * Penanda tangan dokumen Pengadaan. Selama order belum selesai, diambil dari
 * data pejabat saat ini. Saat selesai, disalin ke `pesanan_barang.penanda_tangan`
 * supaya cetak ulang di tahun berikutnya tidak berganti nama.
 */
class PenandaTangan
{
    /** Gabungan: salinan di order (kalau ada), selain itu data saat ini. */
    public static function untuk(PesananBarang $pesanan): array
    {
        $salinan = array_filter($pesanan->penanda_tangan ?? []);

        return $salinan + self::saatIni($pesanan);
    }

    public static function simpan(PesananBarang $pesanan): void
    {
        $pesanan->penanda_tangan = self::saatIni($pesanan->load('panitiaPph.anggota.pegawai'));
        $pesanan->save();
    }

    private static function saatIni(PesananBarang $pesanan): array
    {
        $upt = (bool) $pesanan->unit_kerja_id;
        $pengurus = DataPengurusPekerjaan::where('opd_id', $pesanan->opd_id)->where('unit_kerja_id', $pesanan->unit_kerja_id)
            ->with('pegawai')->get();
        $pejabat = DataPejabat::where('opd_id', $pesanan->opd_id)->where('unit_kerja_id', $pesanan->unit_kerja_id)
            ->with(['pimpinan', 'bendahara'])->first();

        // OPD: Pengguna Anggaran. UPT: Kuasa Pengguna Anggaran.
        $urutan = $upt ? ['kuasa_pengguna_anggaran', 'pengguna_anggaran'] : ['pengguna_anggaran', 'kuasa_pengguna_anggaran'];
        $pa = $pengurus->whereIn('jabatan', $urutan)->sortBy(fn ($r) => array_search($r->jabatan, $urutan))->first();
        $pb = $pengurus->firstWhere('jabatan', 'pengurus_barang');
        $pptk = $pengurus->where('jabatan', 'ppk')->firstWhere('pegawai_id', $pesanan->pptk_id);

        $orang = fn ($p) => $p ? ['nama' => $p->nama, 'nip' => $p->nip] : null;

        return [
            'pa' => $pa ? ['jabatan' => $pa->jabatan, 'nama_jabatan' => $pa->nama_jabatan, 'pegawai' => $orang($pa->pegawai)] : null,
            'pb' => $pb ? [
                'nama_jabatan' => $pb->nama_jabatan,
                'no_sk' => $pb->no_sk,
                'tgl_sk' => $pb->tgl_sk ? \Illuminate\Support\Carbon::parse($pb->tgl_sk)->format('Y-m-d') : null,
                'pegawai' => $orang($pb->pegawai),
            ] : null,
            'pimpinan' => $orang($pejabat?->pimpinan),
            'bendahara' => $pejabat?->bendahara ? $orang($pejabat->bendahara) + ['jabatan' => $pejabat->bendahara_jabatan] : null,
            'pptk' => $pptk ? ['nama_jabatan' => $pptk->nama_jabatan] : null,
            'panitia' => ($pesanan->panitiaPph?->anggota ?? collect())
                ->map(fn ($a) => ['nama' => $a->pegawai?->nama, 'jabatan_panitia' => $a->jabatan_panitia])->values()->all() ?: null,
        ];
    }
}
