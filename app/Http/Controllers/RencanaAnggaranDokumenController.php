<?php

namespace App\Http\Controllers;

use App\Services\UserActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Unduh dokumen bukti RKA (rencana_anggaran.path_dokumen) -- BEDA dari
 * RegulasiDownloadController: ini dokumen internal (data anggaran OPD),
 * bukan publik. Disimpan di disk `dokumen_internal` (di luar
 * storage/app/public, tidak ke-serve webserver sama sekali) dan cuma bisa
 * diunduh lewat sini -- wajib login (route dibungkus middleware `auth`)
 * + applyScope (OPD-nya sendiri, atau Super Admin/Admin lintas-OPD).
 */
class RencanaAnggaranDokumenController extends Controller
{
    public function show(int $id)
    {
        $item = $this->temukanDenganGuard($id);

        UserActivityLogger::log('unduh', 'anggaran', 'rencana-anggaran', "Mengunduh dokumen RKA #{$id}", 'RencanaAnggaran', (string) $id, $item->no_dokumen ?? (string) $id);

        return Storage::disk('dokumen_internal')->download($item->path_dokumen);
    }

    /**
     * Preview dokumen INLINE (bukan paksa unduh) -- dipakai `<iframe>` di
     * modal Edit RKA. ⚠️ Bug nyata ditemukan 2026-08-10: `show()` di atas
     * pakai `Storage::download()` yg SELALU kirim header
     * `Content-Disposition: attachment` -- begitu dipakai sbg `src`
     * iframe, browser LANGSUNG munculin dialog "Save As" nyelonong (bukan
     * nampilin PDF-nya di dalam iframe kayak yg dimaksud), user ngira itu
     * bug UI padahal ini soal header HTTP. `Storage::response()` (beda
     * dari `download()`) defaultnya `Content-Disposition: inline`, browser
     * render PDF-nya langsung di iframe spt yg diharapkan.
     */
    public function preview(int $id)
    {
        $item = $this->temukanDenganGuard($id);

        return Storage::disk('dokumen_internal')->response($item->path_dokumen);
    }

    private function temukanDenganGuard(int $id): object
    {
        $item = DB::table('rencana_anggaran')->where('id', $id)->first();

        if (! $item || ! $item->path_dokumen || ! Storage::disk('dokumen_internal')->exists($item->path_dokumen)) {
            abort(404, 'Dokumen RKA tidak ditemukan.');
        }

        $pengguna = auth()->user();
        if ($pengguna->isPptk()) {
            abort_unless((int) $item->pptk_id === (int) $pengguna->pegawai_id, 403, 'RKA ini tidak ditugaskan kepada Anda.');

            return $item;
        }
        $bolehLihatSemua = $pengguna->isSuperAdmin() || $pengguna->isAdmin();
        if (! $bolehLihatSemua && (int) $item->opd_id !== (int) $pengguna->pegawai?->opd_id) {
            abort(403, 'Dokumen RKA ini bukan milik OPD Anda.');
        }

        // Isolasi OPD vs UPT (CLAUDE.md, ATURAN KERAS): pengguna UPT hanya UPT-nya sendiri, pengguna OPD hanya data level-OPD (tanpa UPT).
        if (! $bolehLihatSemua) {
            $unitPengguna = $pengguna->unitKerjaScopeId();
            $unitItem = $item->unit_kerja_id ? (int) $item->unit_kerja_id : null;
            abort_unless($unitItem === $unitPengguna, 403, 'Dokumen ini bukan milik unit kerja Anda.');
        }

        return $item;
    }
}
