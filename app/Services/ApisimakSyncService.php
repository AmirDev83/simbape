<?php

namespace App\Services;

use App\Models\Opd;
use App\Models\SinkronisasiKonfig;
use App\Models\SyncLog;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Sinkronisasi satu-arah apisimak -> SIMBAPE. Pola direplikasi dari
 * D:\PALUTA\SPPD Online (App\Services\ApisimakSyncService) -- kontrak
 * endpoint/auth/response shape sudah teruji di proyek itu. Beda dengan
 * referensi: Pegawai TIDAK di-bulk-sync (lihat cariPegawaiByNip()), cuma
 * OPD/UPT yang bulk (lihat FSD_SIMBAPE.md §6.1a/§6.1b).
 *
 * Base URL & token asli BELUM ada -- baris tbl_sinkronisasi_konfig di-seed
 * kosong & is_active=false sampai admin isi lewat halaman Integrasi apisimak.
 */
class ApisimakSyncService
{
    /**
     * Sync OPD + UPT (entitas='opd_upt') dalam satu proses -- satu tombol
     * "Sinkron Sekarang" menarik keduanya sekaligus (FSD §6.1a).
     * Matching key: apisimak_id. Baris jenis='opd' -> tabel opd, jenis='upt'
     * -> tabel unit_kerja (dicocokkan ke opd via induk_apisimak_id).
     */
    public function syncOpdUpt(): SyncLog
    {
        $konfig = $this->konfigFor('opd_upt');

        return $this->runSync($konfig, function () use ($konfig) {
            $items = $this->fetchAllPages($konfig);

            $baru = 0;
            $diperbarui = 0;
            $gagal = 0;

            // OPD dulu -- UPT butuh induk_apisimak_id yang menunjuk ke
            // apisimak_id OPD, jadi OPD harus sudah ter-upsert lebih dulu.
            foreach (collect($items)->where('jenis', 'opd')->values() as $row) {
                try {
                    $this->upsertOpdRow($row) ? $baru++ : $diperbarui++;
                } catch (\Throwable $e) {
                    $gagal++;
                    Log::warning('Sync OPD gagal 1 baris', ['apisimak_id' => $row['apisimak_id'] ?? null, 'error' => $e->getMessage()]);
                }
            }

            foreach (collect($items)->where('jenis', 'upt')->values() as $row) {
                try {
                    $this->upsertUnitKerjaRow($row) ? $baru++ : $diperbarui++;
                } catch (\Throwable $e) {
                    $gagal++;
                    Log::warning('Sync UPT gagal 1 baris', ['apisimak_id' => $row['apisimak_id'] ?? null, 'error' => $e->getMessage()]);
                }
            }

            return [
                'status' => $this->statusFor(count($items), $gagal),
                'jumlah_diproses' => count($items),
                'jumlah_baru' => $baru,
                'jumlah_diperbarui' => $diperbarui,
                'jumlah_gagal' => $gagal,
            ];
        });
    }

    /**
     * Cari 1 pegawai by NIP (FSD §6.1b) -- BUKAN bulk sync. Dipanggil dari
     * komponen reusable "Cari via NIP" (livewire.shared.cari-pegawai-nip).
     *
     * ⚠️ Belum dikonfirmasi apakah endpoint pegawai apisimak mendukung
     * filter `nip=` di server (lihat FSD §6.1b). Dikirim best-effort sebagai
     * query param; kalau server mengabaikannya dan tetap balas seluruh
     * dataset, kita filter manual per-halaman dan berhenti begitu ketemu
     * (dibatasi $maxPages supaya tidak menarik ribuan baris tiap pencarian).
     *
     * @return array|null Baris pegawai mentah dari apisimak, atau null kalau tidak ketemu.
     */
    public function cariPegawaiByNip(string $nip, int $maxPages = 5): ?array
    {
        $konfig = $this->konfigFor('pegawai');
        $nip = trim($nip);
        $page = 1;
        $lastPage = 1;

        do {
            $response = Http::withToken($konfig->kredensial)
                ->acceptJson()
                ->timeout(30)
                ->get($konfig->endpoint_url, ['nip' => $nip, 'page' => $page, 'per_page' => 500])
                ->throw();

            $body = $response->json();

            if (! ($body['success'] ?? $body['status'] ?? false)) {
                throw new RuntimeException($body['message'] ?? 'Respons apisimak tidak sukses.');
            }

            $data = $body['data'] ?? [];
            $match = collect($data)->first(fn ($row) => ($row['nip'] ?? null) === $nip);

            if ($match) {
                return $match;
            }

            $lastPage = min((int) data_get($body, 'meta.last_page', 1), $maxPages);
            $page++;
        } while ($page <= $lastPage);

        return null;
    }

    /**
     * Daftar pegawai di bawah 1 OPD ATAU 1 UPT tertentu, dipakai komponen
     * "Pilih Pegawai via OPD/UPT" (gantinya Cari via NIP, FSD §1.3a).
     *
     * $kodeOpd = kolom `kode` OPD, dikirim via filter server `id_skpd`
     * (PENTING: `opd.kode`, BUKAN `apisimak_id` -- terkonfirmasi
     * 2026-08-07). $idUpt = kolom `unit_kerja.id_upt` (BUKAN `kode` --
     * `kode` UPT ternyata level per-kecamatan/induk, 1 kode dipakai
     * ratusan unit sekaligus, jadi tidak unik per-unit; `id_upt` adalah ID
     * unik per-unit, field baru yg ditambahkan apisimak 2026-08-07 khusus
     * utk kebutuhan ini). $nip opsional (exact match) mempersempit hasil
     * di server, boleh dikombinasikan dgn `id_skpd`/`id_upt` (server
     * meng-AND semuanya -- terkonfirmasi lewat pengujian nyata utk
     * `id_skpd`+`nip`).
     *
     * ✅ **Filter server-side utk level UPT SUDAH ADA** (ditambahkan
     * apisimak 2026-08-07, gantikan pola lama yg filter manual di sisi
     * klien pakai `is_upt`+`opd_apisimak_id` -- pola lama itu SUDAH
     * DIHAPUS, tidak dipakai lagi). Backward compatible: baris `unit_kerja`
     * lama yg belum py `id_upt` (belum di-resync ulang) tetap kebaca via
     * `apisimak_id`/`kode`-nya, tapi TIDAK BISA dipakai memfilter pegawai
     * per-UPT sampai disinkron ulang lewat halaman Integrasi apisimak.
     */
    public function daftarPegawaiByEntitas(string $kodeOpd, ?string $idUpt = null, ?string $nip = null, int $maxPages = 10): array
    {
        $konfig = $this->konfigFor('pegawai');
        $all = [];
        $page = 1;
        $lastPage = 1;
        $query = ['id_skpd' => $kodeOpd];

        if ($idUpt) {
            $query['id_upt'] = $idUpt;
        }

        if ($nip) {
            $query['nip'] = $nip;
        }

        do {
            $response = Http::withToken($konfig->kredensial)
                ->acceptJson()
                ->timeout(30)
                ->get($konfig->endpoint_url, [...$query, 'page' => $page, 'per_page' => 500])
                ->throw();

            $body = $response->json();

            if (! ($body['success'] ?? $body['status'] ?? false)) {
                throw new RuntimeException($body['message'] ?? 'Respons apisimak tidak sukses.');
            }

            $all = [...$all, ...($body['data'] ?? [])];
            $lastPage = min((int) data_get($body, 'meta.last_page', 1), $maxPages);
            $page++;
        } while ($page <= $lastPage);

        return $all;
    }

    /**
     * Lightweight reachability/auth check, dipakai tombol "Tes Koneksi".
     */
    public function testConnection(string $entitas): bool
    {
        $konfig = $this->konfigFor($entitas, throwIfMissing: false);

        if (! $konfig || ! $konfig->endpoint_url) {
            return false;
        }

        try {
            $response = Http::withToken($konfig->kredensial)
                ->acceptJson()
                ->timeout(15)
                ->get($konfig->endpoint_url, ['page' => 1, 'per_page' => 1]);

            return $response->successful() && (bool) data_get($response->json(), 'success', data_get($response->json(), 'status'));
        } catch (\Throwable $e) {
            Log::warning('ApisimakSyncService::testConnection gagal', ['entitas' => $entitas, 'error' => $e->getMessage()]);

            return false;
        }
    }

    protected function upsertOpdRow(array $row): bool
    {
        $isNew = ! Opd::where('apisimak_id', $row['apisimak_id'])->exists();

        // Sinkron boleh menonaktifkan, tapi tidak mengaktifkan kembali OPD yang
        // sudah dinonaktifkan di SIMBAPE.
        $aktif = (bool) ($row['is_active'] ?? true);

        Opd::updateOrCreate(
            ['apisimak_id' => $row['apisimak_id']],
            ($isNew || ! $aktif ? ['status_aktif' => $aktif] : []) + [
                'kode' => $row['kode'],
                'nama' => $row['nama'],
                'alamat' => $row['alamat'] ?? null,
                'telepon' => $row['no_telp'] ?? $row['telepon'] ?? null,
                'sumber_data' => 'apisimak',
                'synced_at' => now(),
            ]
        );

        return $isNew;
    }

    protected function upsertUnitKerjaRow(array $row): bool
    {
        $opdId = Opd::where('apisimak_id', $row['induk_apisimak_id'] ?? null)->value('id');

        if (! $opdId) {
            throw new RuntimeException('OPD induk (apisimak_id=' . ($row['induk_apisimak_id'] ?? '-') . ') belum ada -- pastikan baris jenis=opd tersinkron lebih dulu.');
        }

        $isNew = ! UnitKerja::where('apisimak_id', $row['apisimak_id'])->exists();

        UnitKerja::updateOrCreate(
            ['apisimak_id' => $row['apisimak_id']],
            [
                'opd_id' => $opdId,
                'kode' => $row['kode'],
                'id_upt' => $row['id_upt'] ?? null,
                'nama' => $row['nama'],
                'status_aktif' => (bool) ($row['is_active'] ?? true),
                'sumber_data' => 'apisimak',
                'synced_at' => now(),
            ]
        );

        return $isNew;
    }

    /**
     * Ambil semua halaman lewat meta.last_page, gabung jadi satu array data.
     */
    protected function fetchAllPages(SinkronisasiKonfig $konfig, array $extraQuery = []): array
    {
        $all = [];
        $page = 1;
        $lastPage = 1;

        do {
            $response = Http::withToken($konfig->kredensial)
                ->acceptJson()
                ->timeout(30)
                ->get($konfig->endpoint_url, [...$extraQuery, 'page' => $page, 'per_page' => 500])
                ->throw();

            $body = $response->json();

            if (! ($body['success'] ?? $body['status'] ?? false)) {
                throw new RuntimeException($body['message'] ?? 'Respons apisimak tidak sukses.');
            }

            $all = [...$all, ...($body['data'] ?? [])];
            $lastPage = (int) data_get($body, 'meta.last_page', 1);
            $page++;
        } while ($page <= $lastPage);

        return $all;
    }

    protected function statusFor(int $jumlahDiproses, int $jumlahGagal): string
    {
        if ($jumlahGagal === 0) {
            return 'sukses';
        }

        return $jumlahGagal >= $jumlahDiproses ? 'gagal' : 'sebagian';
    }

    protected function konfigFor(string $entitas, bool $throwIfMissing = true): ?SinkronisasiKonfig
    {
        $query = SinkronisasiKonfig::where('entitas', $entitas)->where('is_active', true);

        return $throwIfMissing ? $query->firstOrFail() : $query->first();
    }

    protected function runSync(SinkronisasiKonfig $konfig, \Closure $callback): SyncLog
    {
        $mulai = Carbon::now();

        $log = SyncLog::create([
            'konfig_id' => $konfig->id,
            'entitas' => $konfig->entitas,
            'status' => 'gagal',
            'jumlah_diproses' => 0,
            'jumlah_baru' => 0,
            'jumlah_diperbarui' => 0,
            'jumlah_gagal' => 0,
            'mulai_at' => $mulai,
            'created_at' => $mulai,
        ]);

        try {
            $result = $callback();

            $log->update([
                'status' => $result['status'] ?? 'sukses',
                'jumlah_diproses' => $result['jumlah_diproses'] ?? 0,
                'jumlah_baru' => $result['jumlah_baru'] ?? 0,
                'jumlah_diperbarui' => $result['jumlah_diperbarui'] ?? 0,
                'jumlah_gagal' => $result['jumlah_gagal'] ?? 0,
                'selesai_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'gagal',
                'pesan_error' => $e->getMessage(),
                'selesai_at' => Carbon::now(),
            ]);

            $konfig->update([
                'terakhir_sinkron_at' => Carbon::now(),
                'terakhir_sinkron_status' => 'gagal',
            ]);

            throw $e;
        }

        $konfig->update([
            'terakhir_sinkron_at' => Carbon::now(),
            'terakhir_sinkron_status' => $log->status,
        ]);

        return $log->fresh();
    }
}
