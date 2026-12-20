<?php

namespace App\Livewire\Persediaan\Pengadaan;

use App\Models\ItemPesananBarang;
use App\Models\PesananBarang;
use App\Models\RencanaAnggaran;
use App\Models\RencanaAnggaranDetail;

/** Hitungan sisa pagu/kuantitas & status RKA akibat Order -- dipakai FormOrder dan Index. */
trait HitungSisaRka
{
    // ─── Helper nilai/guard (dipakai lintas tahap) ───────────────────────

    /** Total nilai (harga ORDER) yang sudah "dijatah" ke Order AKTIF dari RKA ini. */
    private function nilaiSudahDipesan(RencanaAnggaran $rka): float
    {
        return (float) ItemPesananBarang::whereHas(
            'pesananBarang',
            fn ($q) => $q->where('rencana_anggaran_id', $rka->id)->where('status', '!=', 'dibatalkan')
        )->sum('subtotal');
    }

    private function sisaPagu(RencanaAnggaran $rka): float
    {
        return (float) $rka->pagu_anggaran - $this->nilaiSudahDipesan($rka);
    }

    /** Recompute (bukan increment manual) -- pola sama `hitungUlangRincian()` di RKA. */
    private function hitungUlangKuantitasDipesan(RencanaAnggaranDetail $detail): void
    {
        $terpakai = ItemPesananBarang::where('rencana_anggaran_detail_id', $detail->id)
            ->whereHas('pesananBarang', fn ($q) => $q->where('status', '!=', 'dibatalkan'))
            ->sum('kuantitas');
        $detail->update(['kuantitas_dipesan' => $terpakai]);
    }

    /**
     * RKA HANYA tau draft (blm ada Order aktif) / diproses (ada Order
     * aktif, sisa pagu masih ada) / selesai (sisa pagu 0) -- transisi
     * MURNI efek samping akumulasi Order, RKA sendiri tidak punya tombol
     * ubah status manual (lihat docblock `RencanaAnggaran`).
     */
    private function sinkronStatusRka(RencanaAnggaran $rka): void
    {
        $rka->refresh();
        $adaOrderAktif = PesananBarang::where('rencana_anggaran_id', $rka->id)->where('status', '!=', 'dibatalkan')->exists();
        $sisa = $this->sisaPagu($rka);

        $statusBaru = match (true) {
            $adaOrderAktif && $sisa <= 0 => 'selesai',
            $adaOrderAktif => 'diproses',
            default => 'draft',
        };

        if ($rka->status !== $statusBaru) {
            $rka->update(['status' => $statusBaru]);
        }
    }
}
