<?php

namespace App\Http\Controllers;

use App\Services\UserActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Unduh berkas Pengumuman/Regulasi -- publik (dipakai landing page & admin),
 * tidak perlu login. Titik satu-satunya yang menaikkan
 * `pengumuman.jumlah_unduhan`, berlaku utk KEDUA kategori (dulu cuma
 * Regulasi yang punya penghitung unduhan lewat RegulasiDownloadController --
 * digabung 2026-08-08 saat Regulasi diserap jadi kategori di Pengumuman).
 */
class PengumumanBerkasController extends Controller
{
    public function show(int $id)
    {
        $item = DB::table('pengumuman')->where('id', $id)->first();

        // Tamu publik (landing page) cuma boleh unduh yg dipublikasikan;
        // pengguna login (admin kelola Pengumuman) boleh unduh berkas apa
        // pun yg masih dipunya baris ini, termasuk yg lagi disembunyikan,
        // utk keperluan review sebelum dipublikasikan lagi.
        if (! $item || (! auth()->check() && ! $item->dipublikasikan) || ! $item->berkas || ! Storage::disk('public')->exists($item->berkas)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        DB::table('pengumuman')->where('id', $id)->increment('jumlah_unduhan');

        UserActivityLogger::log('unduh', 'administrator', 'pengumuman', "Mengunduh {$item->kategori}: {$item->judul}", 'Pengumuman', (string) $id, $item->judul);

        return Storage::disk('public')->download($item->berkas, $item->judul . '.' . pathinfo($item->berkas, PATHINFO_EXTENSION));
    }
}
