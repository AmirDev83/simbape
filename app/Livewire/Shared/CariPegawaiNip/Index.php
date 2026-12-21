<?php

namespace App\Livewire\Shared\CariPegawaiNip;

use App\Models\Opd;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Services\ApisimakSyncService;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

/**
 * Komponen reusable "Cari via NIP" (FSD §6.1b). Embed di form manapun yang
 * butuh pilih/tambah Pegawai (dipakai di modal Tetapkan PPK, `Persediaan\
 * DataPengurusPekerjaan\Index`) — TIDAK berdiri sendiri sebagai halaman.
 * Alur: ketik NIP → cek lokal dulu → kalau belum ada, cari ke apisimak →
 * tampilkan hasil utk dikonfirmasi → simpan/pakai Pegawai → pancarkan
 * event `pegawai-dipilih` ke komponen induk.
 *
 * ⚠️ Mode isi manual DIHAPUS TOTAL 2026-08-08 (dikonfirmasi user: "wajib
 * sumber kebenaran pegawai dari apisimak") — kalau NIP tidak ketemu di
 * apisimak (atau OPD-nya tidak bisa dicocokkan otomatis), tampilkan error
 * SAJA, TIDAK ADA jalan pintas isi manual. Konsisten dgn `PilihPegawaiOpd`
 * yg dari awal memang tidak pernah punya mode manual sama sekali.
 */
class Index extends Component
{
    public string $nip = '';

    public ?array $hasilApisimak = null;

    public bool $sudahDicari = false;

    public ?string $pesanError = null;

    public function cari(ApisimakSyncService $service): void
    {
        $this->validate(['nip' => 'required|string|min:5|max:30']);

        $this->pesanError = null;
        $this->hasilApisimak = null;
        $this->sudahDicari = true;

        // 1. Cek dulu apakah pegawai dengan NIP ini sudah ada di master lokal
        $existing = Pegawai::withTrashed()->where('nip', $this->nip)->first();
        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $this->pilih($existing->id, $existing->nama);
            return;
        }

        // 2. Cari ke apisimak
        try {
            $hasil = $service->cariPegawaiByNip($this->nip);
        } catch (\Throwable $e) {
            $this->pesanError = 'Gagal menghubungi apisimak: ' . $e->getMessage() . ' — coba lagi nanti.';
            return;
        }

        if (! $hasil) {
            $this->pesanError = 'NIP tidak ditemukan di apisimak. Pastikan NIP benar, atau data pegawai ini belum tersinkron dari apisimak.';
            return;
        }

        $this->hasilApisimak = $hasil;
    }

    public function gunakanHasilApisimak(): void
    {
        if (! $this->hasilApisimak) {
            return;
        }

        $data = $this->hasilApisimak;
        $opdApisimakId = $data['opd_apisimak_id'] ?? null;

        // Pegawai apisimak kadang tercatat di level UPT (mis. puskesmas di
        // bawah Dinas Kesehatan), bukan langsung di level OPD induk. Karena
        // baris apisimak jenis 'upt' kita petakan ke tabel unit_kerja (§6.1a,
        // BUKAN ke opd), opd_apisimak_id pegawai bisa merujuk ke salah satu
        // dari 2 tabel itu -- coba opd dulu, baru unit_kerja. Ditemukan lewat
        // percobaan sungguhan 2026-08-07 (insert gagal "opd_id cannot be
        // null" krn cuma dicek ke tabel opd).
        $opdId = Opd::where('apisimak_id', $opdApisimakId)->value('id');
        $unitKerjaId = null;

        if (! $opdId && $opdApisimakId) {
            $unitKerja = UnitKerja::where('apisimak_id', $opdApisimakId)->first();
            if ($unitKerja) {
                $opdId = $unitKerja->opd_id;
                $unitKerjaId = $unitKerja->id;
            }
        }

        if (! $opdId) {
            // Tidak bisa dicocokkan otomatis ke OPD/Unit Kerja manapun --
            // GAGAL, bukan alihkan ke manual (dihapus 2026-08-08). Perlu
            // dibetulkan lewat sinkronisasi apisimak_id OPD/UPT, bukan
            // input tangan.
            Log::warning('CariPegawaiNip: opd_apisimak_id pegawai tidak cocok ke opd/unit_kerja manapun', [
                'nip' => $data['nip'] ?? $this->nip,
                'opd_apisimak_id' => $opdApisimakId,
            ]);

            $this->pesanError = 'Data ditemukan di apisimak, tapi OPD/Unit Kerja-nya tidak bisa dicocokkan otomatis ke data lokal. Hubungi Super Admin untuk perbaiki sinkronisasi OPD/UPT.';
            $this->hasilApisimak = null;

            return;
        }

        $pegawai = Pegawai::withTrashed()->updateOrCreate(
            ['simpeg_id' => $data['simpeg_id'] ?? null],
            [
                'nip' => $data['nip'] ?? $this->nip,
                'nama' => $data['nama_lengkap'] ?? $data['nama'] ?? '-',
                'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                'jabatan' => $data['jabatan'] ?? null,
                'pangkat' => $data['pangkat'] ?? null,
                'golongan' => $data['golongan'] ?? null,
                'opd_id' => $opdId,
                'unit_kerja_id' => $unitKerjaId,
                'status_aktif' => true,
                'sumber_data' => 'simpeg',
                'synced_at' => now(),
            ]
        );

        $this->pilih($pegawai->id, $pegawai->nama);
    }

    public function batal(): void
    {
        $this->reset(['nip', 'hasilApisimak', 'sudahDicari', 'pesanError']);
    }

    private function pilih(int $pegawaiId, string $nama): void
    {
        $this->dispatch('pegawai-dipilih', pegawaiId: $pegawaiId, nama: $nama);
        $this->batal();
    }

    public function render()
    {
        return view('livewire.shared.cari-pegawai-nip.index');
    }
}
