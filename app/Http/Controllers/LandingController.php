<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/**
 * Halaman awal publik ("/") -- keputusan user 2026-08-07: "landing page
 * belum di buat; harusnya halaman awal adalah landing page sekaligus juga
 * menampilkan pengumuman dan regulasi". Tidak perlu login, jadi controller
 * biasa (bukan Livewire) sudah cukup -- tidak ada interaksi dinamis di sini.
 *
 * Regulasi digabung ke tabel `pengumuman` 2026-08-08 (kolom `kategori`) --
 * query di sini tetap 2 (beda kategori, urutan, limit), tapi dari 1 tabel.
 */
class LandingController extends Controller
{
    public function index()
    {
        $pengumuman = DB::table('pengumuman')
            ->where('kategori', 'pengumuman')
            ->where('dipublikasikan', true)
            ->orderByDesc('dipublikasikan_pada')
            ->limit(6)
            ->get();

        $regulasi = DB::table('pengumuman')
            ->where('kategori', 'regulasi')
            ->where('dipublikasikan', true)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('landing', [
            'pengumuman' => $pengumuman,
            'regulasi' => $regulasi,
        ]);
    }
}
