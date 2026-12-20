<?php

namespace App\Livewire\Persediaan\RencanaAnggaran;

use App\Services\RkaImportService;
use App\Services\UserActivityLogger;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Modal Import RKA dari Excel SIPD -- komponen TERPISAH dari halaman RKA supaya
 * upload/simulasi/import TIDAK me-render ulang seluruh halaman (list + statistik),
 * yg tadinya terasa seperti modal "refresh". Hanya Super Admin (keputusan user 2026-11-12).
 * Alur: pilih file -> Simulasi (transaksi di-rollback) -> Jalankan Import.
 */
class ImportRka extends Component
{
    use WithFileUploads;

    public $terbuka = false;
    public $fileImport;
    public ?array $laporanImport = null;
    public bool $importSimulasi = false;
    public bool $importSelesai = false;

    private function ditolak(): bool
    {
        if (auth()->user()?->isSuperAdmin()) {
            return false;
        }

        $this->terbuka = false;
        session()->flash('error', 'Import RKA hanya dapat dilakukan oleh Super Admin.');

        return true;
    }

    #[On('buka-import')]
    public function buka(): void
    {
        if ($this->ditolak()) {
            return;
        }

        $this->reset(['fileImport', 'laporanImport', 'importSimulasi', 'importSelesai']);
        $this->resetValidation();
        $this->terbuka = true;
    }

    public function tutup(): void
    {
        $this->terbuka = false;
        $this->reset(['fileImport', 'laporanImport', 'importSimulasi', 'importSelesai']);
        $this->resetValidation();
    }

    /** Ganti file = hasil simulasi sebelumnya tidak berlaku lagi. */
    public function updatedFileImport(): void
    {
        $this->laporanImport = null;
        $this->importSimulasi = false;
        $this->importSelesai = false;
    }

    public function simulasiImport(): void
    {
        $this->proses(true);
    }

    public function jalankanImport(): void
    {
        if (! $this->importSimulasi || $this->importSelesai) {
            $this->addError('fileImport', 'Jalankan Simulasi dulu sebelum import.');

            return;
        }

        $this->proses(false);
    }

    private function proses(bool $dryRun): void
    {
        if ($this->ditolak()) {
            return;
        }

        $this->validate(['fileImport' => 'required|file|mimes:xlsx|max:20480']);

        try {
            $laporan = (new RkaImportService(auth()->user(), true))->jalankan($this->fileImport->getRealPath(), $dryRun, $this->fileImport->getClientOriginalName());
        } catch (\Throwable $e) {
            report($e);
            $this->addError('fileImport', 'File gagal diproses: ' . $e->getMessage());

            return;
        }

        $this->laporanImport = $laporan;
        $this->importSimulasi = true;

        if (! $dryRun) {
            $this->importSelesai = true;
            UserActivityLogger::log(
                'tambah', 'persediaan', 'rencana-anggaran',
                "Import RKA dari Excel: {$laporan['rka_dibuat']} RKA & {$laporan['detail_dibuat']} baris barang dibuat (total Rp " . number_format($laporan['total_pagu_dibuat'], 0, ',', '.') . "), {$laporan['rka_dilewati']} RKA dilewati (sudah ada)",
                'RencanaAnggaran', null, 'import',
                null, array_diff_key($laporan, ['tanpa_harga' => 1, 'ditolak' => 1, 'master_baru' => 1]),
            );
            session()->flash('success', "Import selesai: {$laporan['rka_dibuat']} RKA dibuat, {$laporan['rka_dilewati']} dilewati.");
            $this->dispatch('rka-diimport');
        }
    }

    public function render()
    {
        return view('livewire.persediaan.rencana-anggaran.import-rka');
    }
}
