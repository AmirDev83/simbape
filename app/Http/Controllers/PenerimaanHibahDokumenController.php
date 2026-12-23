<?php

namespace App\Http\Controllers;

use App\Services\UserActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Unduh/preview dokumen bukti Penerimaan Hibah (`penerimaan_barang.path_dokumen`)
 * -- pola SAMA PERSIS `RencanaAnggaranDokumenController` (disk internal,
 * `response()` bukan `download()` utk preview iframe, guard scope OPD).
 */
class PenerimaanHibahDokumenController extends Controller
{
    public function show(int $id)
    {
        $item = $this->temukanDenganGuard($id);

        UserActivityLogger::log('unduh', 'persediaan', 'penerimaan-hibah', "Mengunduh dokumen Penerimaan Hibah #{$id}", 'PenerimaanBarang', (string) $id, $item->no_transaksi ?? (string) $id);

        return Storage::disk('dokumen_internal')->download($item->path_dokumen);
    }

    public function preview(int $id)
    {
        $item = $this->temukanDenganGuard($id);

        return Storage::disk('dokumen_internal')->response($item->path_dokumen);
    }

    private function temukanDenganGuard(int $id): object
    {
        $item = DB::table('penerimaan_barang')->where('id', $id)->first();

        if (! $item || ! $item->path_dokumen || ! Storage::disk('dokumen_internal')->exists($item->path_dokumen)) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        $pengguna = auth()->user();
        $bolehLihatSemua = $pengguna->isSuperAdmin() || $pengguna->isAdmin();
        if (! $bolehLihatSemua && (int) $item->opd_id !== (int) $pengguna->pegawai?->opd_id) {
            abort(403, 'Dokumen ini bukan milik OPD Anda.');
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
