<?php

namespace App\Services;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Import RKA dari file Excel SIPD (contoh: docs/RKA_2026.xlsx), FSD §9 v3.56.
 *
 * Format file: sheet 1 = 1 baris per barang (KODE SKPD/SUB UNIT, struktur
 * Urusan..Sub Kegiatan, Sumber Dana, Rekening, Kelompok Barang, Standar
 * Harga, PAGU); sheet 2 ("ssh_*") = katalog Standar Harga. Kolom `@`
 * (harga), `JUMLAH` (kuantitas), `SATUAN` di sheet 1 hanyalah RUMUS VLOOKUP
 * ke sheet 2 -- TIDAK dibaca; harga/satuan diambil langsung dari sheet 2,
 * kuantitas = PAGU / harga.
 *
 * Aturan yg sudah dikonfirmasi user:
 *  - Master (Urusan/Bidang/Program/Kegiatan/Sub Kegiatan/Sumber Dana/
 *    Rekening/Jenis Barang/Barang) di-AUTO-BUAT (upsert by kode), TIDAK
 *    menimpa data yg sudah ada.
 *  - OPD/UPT TIDAK pernah dibuat dari import ini -- harus sudah ada dari
 *    sinkron apisimak. Dicocokkan lewat `kode_sipd` (diisi otomatis saat
 *    pertama kali cocok lewat NAMA ternormalisasi), baris yg tidak cocok
 *    dilaporkan & dilewati.
 *  - Sub unit di file yg ternyata OPD tersendiri di apisimak (mis. RSUD)
 *    diperlakukan sbg OPD itu (RKA-nya milik OPD tsb, bukan UPT Dinkes).
 *  - Operator hanya memproses baris miliknya (OPD/UPT-scoped).
 *  - RKA yg kombinasi kuncinya sudah ada DILEWATI (aman utk import ulang).
 *  - Barang yg SSH-nya tidak ada di sheet 2: kuantitas 1 x harga = PAGU,
 *    barang master dibuat berharga 0, dicatat di laporan 'tanpa_harga'.
 *
 * `jalankan($path, dryRun: true)` menjalankan SELURUH proses di dalam
 * transaksi lalu ROLLBACK -- laporan simulasi 100% sama dgn eksekusi nyata.
 */
class RkaImportService
{
    private const HEADER_WAJIB = [
        'TAHUN', 'KODE URUSAN', 'NAMA URUSAN', 'KODE SKPD', 'NAMA SKPD', 'KODE SUB UNIT', 'NAMA SUB UNIT',
        'KODE BIDANG URUSAN', 'NAMA BIDANG URUSAN', 'KODE PROGRAM', 'NAMA PROGRAM', 'KODE KEGIATAN',
        'NAMA KEGIATAN', 'KODE SUB KEGIATAN', 'NAMA SUB KEGIATAN', 'KODE SUMBER DANA', 'NAMA SUMBER DANA',
        'KODE REKENING', 'NAMA REKENING',
        'KODE STANDAR HARGA', 'NAMA STANDAR HARGA', 'PAGU',
    ];

    private const HEADER_SSH = ['KODE KELOMPOK BARANG', 'URAIAN KELOMPOK BARANG', 'KODE BARANG', 'URAIAN BARANG', 'SPESIFIKASI', 'SATUAN', 'HARGA SATUAN'];

    private array $cacheMaster = [];
    private array $laporan = [];
    private array $noRkaCounter = [];

    private array $opdSemua = [];
    private array $ukSemua = [];
    private array $opdSipd = [];
    private array $ukSipd = [];
    private array $opdNorm = [];
    private array $ukNorm = [];
    private array $opdKompak = [];
    private array $ukKompak = [];
    private array $kelompokSsh = [];
    private ?int $riwayatId = null;

    /**
     * @param bool $subUnitOpdSebagaiUpt DEFAULT true (keputusan user 2026-11-12: di SIPD sub unit = bagian dari
     *        SKPD induknya). Sub unit di file yg di apisimak ternyata OPD tersendiri (mis. RSUD, di SIPD = sub unit
     *        Dinkes) dijadikan UPT LOKAL di bawah OPD induknya di SIPD. UPT itu dibuat TANPA apisimak_id
     *        (sumber_data=manual), jadi sinkron apisimak tidak pernah menimpa/menduplikasinya; OPD aslinya di
     *        apisimak tidak disentuh. Set false = RKA dicatat sbg milik OPD apisimak itu sendiri.
     *        Hanya berlaku utk Super Admin/Admin (membuat UPT bukan wewenang operator -- utk operator selalu
     *        jatuh ke perilaku false).
     */
    public function __construct(private ?Pengguna $user = null, private bool $subUnitOpdSebagaiUpt = true)
    {
    }

    public function jalankan(string $path, bool $dryRun = false, ?string $namaFile = null): array
    {
        // Import massal = hanya Super Admin (user null = CLI artisan, operator server).
        if ($this->user && ! $this->user->isSuperAdmin()) {
            throw new RuntimeException('Import RKA hanya dapat dilakukan oleh Super Admin.');
        }

        @set_time_limit(0);
        @ini_set('memory_limit', '768M');

        [$baris, $ssh] = $this->bacaFile($path);
        $this->siapkanLaporan(count($baris));
        $this->muatOpdUpt();

        DB::beginTransaction();
        try {
            $this->riwayatId = DB::table('riwayat_import_rka')->insertGetId([
                'nama_file' => $namaFile ?? basename($path),
                'dibuat_oleh' => $this->user?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->proses($baris, $ssh);

            if ($dryRun) {
                DB::rollBack();
            } else {
                $this->simpanRiwayat($path, $baris);
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->laporan['dry_run'] = $dryRun;
        $this->laporan['ditolak'] = array_values($this->laporan['ditolak']);
        $this->laporan['tanpa_harga_jumlah'] = count($this->laporan['tanpa_harga']);
        $this->laporan['tanpa_harga'] = array_slice($this->laporan['tanpa_harga'], 0, 200);

        return $this->laporan;
    }

    /** Lengkapi baris riwayat + simpan salinan file aslinya. */
    private function simpanRiwayat(string $path, array $baris): void
    {
        $tujuan = "rka-import/{$this->riwayatId}-" . now()->format('Ymd_His') . '.xlsx';
        if (! Storage::disk('dokumen_internal')->put($tujuan, file_get_contents($path))) {
            throw new RuntimeException('File import gagal disimpan.');
        }

        DB::table('riwayat_import_rka')->where('id', $this->riwayatId)->update([
            'path_file' => $tujuan,
            'tahun_anggaran' => mb_substr(implode(', ', array_unique(array_column($baris, 'TAHUN'))), 0, 50),
            'baris_total' => $this->laporan['baris_total'],
            'rka_dibuat' => $this->laporan['rka_dibuat'],
            'rka_dilewati' => $this->laporan['rka_dilewati'],
            'detail_dibuat' => $this->laporan['detail_dibuat'],
            'total_pagu' => $this->laporan['total_pagu_dibuat'],
            'ditolak' => json_encode(array_values($this->laporan['ditolak'])),
        ]);
    }

    // ─── Baca file ──────────────────────────────────────────────────────

    private function bacaFile(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $baris = null;
        $ssh = null;

        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            $data = $sheet->toArray(null, false, false, false);
            if (! $data) {
                continue;
            }
            $header = array_map(fn ($h) => strtoupper(trim((string) $h)), array_shift($data));
            $idx = array_flip($header);

            // SEMUA sheet yg cocok dibaca & digabung (bukan cuma yg pertama) -- file bisa
            // dipecah per OPD/kelompok ke beberapa sheet. Duplikat antar-sheet aman: RKA
            // dgn kunci unik sama dilewati.
            if (! array_diff(self::HEADER_WAJIB, $header)) {
                $baris = array_merge($baris ?? [], $this->petakan($data, $idx, self::HEADER_WAJIB));
            } elseif (! array_diff(self::HEADER_SSH, $header)) {
                $ssh ??= [];
                foreach ($this->petakan($data, $idx, self::HEADER_SSH) as $r) {
                    if ($r['KODE BARANG'] !== '') {
                        $ssh[$r['KODE BARANG']] = $r;
                        $this->kelompokSsh[$r['KODE KELOMPOK BARANG']] ??= $r['URAIAN KELOMPOK BARANG'];
                    }
                }
            }
        }

        $spreadsheet->disconnectWorksheets();

        if ($baris === null) {
            throw new RuntimeException('Sheet data RKA tidak ditemukan -- pastikan file memuat kolom: ' . implode(', ', array_slice(self::HEADER_WAJIB, 0, 8)) . ', dst (format export SIPD).');
        }

        return [$baris, $ssh ?? []];
    }

    private function petakan(array $data, array $idx, array $kolom): array
    {
        $hasil = [];
        foreach ($data as $row) {
            $r = [];
            foreach ($kolom as $k) {
                $v = $row[$idx[$k]] ?? null;
                $r[$k] = is_string($v) ? trim($v) : ($v ?? '');
            }
            if ($r[$kolom[0]] === '' && ($r['KODE STANDAR HARGA'] ?? $r['KODE BARANG'] ?? '') === '') {
                continue; // baris kosong
            }
            $hasil[] = $r;
        }

        return $hasil;
    }

    private function siapkanLaporan(int $totalBaris): void
    {
        $this->laporan = [
            'baris_total' => $totalBaris,
            'baris_diproses' => 0,
            'baris_di_luar_wewenang' => 0,
            'ditolak' => [],
            'rka_dibuat' => 0,
            'rka_dilewati' => 0,
            'detail_dibuat' => 0,
            'detail_dilewati' => 0,
            'total_pagu_dibuat' => 0,
            'master_baru' => [],
            'pemetaan_baru' => 0,
            'tanpa_harga' => [],
            'rka_tanpa_ppk' => 0,
            'upt_lokal_dibuat' => [],
        ];
    }

    // ─── Pemetaan OPD/UPT ───────────────────────────────────────────────

    private function muatOpdUpt(): void
    {
        foreach (DB::table('opd')->get() as $o) {
            $this->opdSemua[$o->id] = $o;
            if ($o->kode_sipd) {
                $this->opdSipd[$o->kode_sipd] = $o->id;
            }
            $this->opdNorm[$this->norm($o->nama)][] = $o->id;
            $this->opdKompak[$this->kompak($o->nama)][] = $o->id;
        }
        foreach (DB::table('unit_kerja')->get() as $u) {
            $this->ukSemua[$u->id] = $u;
            if ($u->kode_sipd) {
                $this->ukSipd[$u->kode_sipd] = $u->id;
            }
            $this->ukNorm[$this->norm($u->nama)][] = $u->id;
            $this->ukKompak[$this->kompak($u->nama)][] = $u->id;
        }
    }

    /** Normalisasi nama: huruf kecil, tanpa tanda baca, alias antar-sistem disamakan. */
    private function norm(string $nama): string
    {
        $n = mb_strtolower($nama);
        $n = str_replace(['kantor camat', 'kabupaten padang lawas utara', 'dewan perwakilan rakyat daerah'], ['kecamatan', '', 'dprd'], $n);
        $n = preg_replace('/^(uptd|upt)\s+/u', '', trim($n));
        $n = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $n);

        return trim(preg_replace('/\s+/u', ' ', $n));
    }

    /** Cadangan: nama tanpa spasi sama sekali ("NAPAGADUNG" vs "NAPA GADUNG"). */
    private function kompak(string $nama): string
    {
        return str_replace(' ', '', $this->norm($nama));
    }

    /** @return array{0:int,1:?int}|string  [opd_id efektif, unit_kerja_id|null] atau pesan alasan gagal */
    private function petakanEntitas(string $kodeSkpd, string $namaSkpd, string $kodeSub, string $namaSub): array|string
    {
        $opdSkpd = $this->cariOpd($kodeSkpd, $namaSkpd);

        if ($kodeSub === $kodeSkpd) {
            if ($opdSkpd === null) {
                return "OPD tidak ditemukan di apisimak: {$namaSkpd}";
            }
            $this->simpanKodeSipd('opd', $opdSkpd, $kodeSkpd);

            return [$opdSkpd, null];
        }

        // Sub unit: UPT dulu (kode_sipd lalu nama, dibatasi ke OPD induknya).
        $uk = $this->ukSipd[$kodeSub] ?? null;
        if ($uk === null) {
            $kandidat = $this->ukNorm[$this->norm($namaSub)] ?? $this->ukKompak[$this->kompak($namaSub)] ?? [];
            if ($opdSkpd !== null) {
                $kandidat = array_values(array_filter($kandidat, fn ($id) => $this->ukSemua[$id]->opd_id === $opdSkpd));
            }
            if (count($kandidat) > 1) {
                return "Nama sub unit ambigu (lebih dari 1 UPT cocok): {$namaSub}";
            }
            $uk = $kandidat[0] ?? null;
        }
        if ($uk !== null) {
            $this->simpanKodeSipd('unit_kerja', $uk, $kodeSub);

            return [$this->ukSemua[$uk]->opd_id, $uk];
        }

        // Bukan UPT -- mungkin OPD tersendiri di apisimak (kasus RSUD).
        $opdSub = $this->cariOpd($kodeSub, $namaSub);
        if ($opdSub !== null && $opdSkpd !== null && $this->subUnitOpdSebagaiUpt && $this->istimewa()) {
            return [$opdSkpd, $this->buatUptLokal($opdSkpd, $kodeSub, $namaSub)];
        }
        if ($opdSub !== null) {
            $this->simpanKodeSipd('opd', $opdSub, $kodeSub);

            return [$opdSub, null];
        }

        return "UPT/OPD tidak ditemukan di apisimak: {$namaSub} (sub unit dari {$namaSkpd})";
    }

    /** UPT lokal utk opsi $subUnitOpdSebagaiUpt -- kode = kode SIPD (unik), tanpa apisimak_id. */
    private function buatUptLokal(int $opdId, string $kodeSipd, string $nama): int
    {
        $id = DB::table('unit_kerja')->insertGetId([
            'opd_id' => $opdId,
            'kode' => $kodeSipd,
            'kode_sipd' => $kodeSipd,
            'nama' => mb_substr($nama, 0, 255),
            'status_aktif' => true,
            'sumber_data' => 'manual',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->ukSipd[$kodeSipd] = $id;
        $this->ukSemua[$id] = (object) ['id' => $id, 'opd_id' => $opdId];
        $this->laporan['upt_lokal_dibuat'][] = $nama;

        return $id;
    }

    private function cariOpd(string $kodeSipd, string $nama): ?int
    {
        if (isset($this->opdSipd[$kodeSipd])) {
            return $this->opdSipd[$kodeSipd];
        }
        $kandidat = $this->opdNorm[$this->norm($nama)] ?? $this->opdKompak[$this->kompak($nama)] ?? [];

        return count($kandidat) === 1 ? $kandidat[0] : null;
    }

    private function simpanKodeSipd(string $tabel, int $id, string $kodeSipd): void
    {
        $peta = $tabel === 'opd' ? 'opdSipd' : 'ukSipd';
        if (isset($this->{$peta}[$kodeSipd])) {
            return;
        }
        DB::table($tabel)->where('id', $id)->update(['kode_sipd' => $kodeSipd]);
        $this->{$peta}[$kodeSipd] = $id;
        $this->laporan['pemetaan_baru']++;
    }

    private function dalamWewenang(int $opdId, ?int $ukId): bool
    {
        if (! $this->user || $this->user->isSuperAdmin() || $this->user->isAdmin()) {
            return true;
        }

        return $opdId === (int) $this->user->pegawai?->opd_id
            && $ukId === ($this->user->unitKerjaScopeId() ?: null);
    }

    private function istimewa(): bool
    {
        return ! $this->user || $this->user->isSuperAdmin() || $this->user->isAdmin();
    }

    // ─── Proses ─────────────────────────────────────────────────────────

    private function proses(array $baris, array $ssh): void
    {
        $petaEntitas = [];
        $grup = [];

        foreach ($baris as $r) {
            $kunciEntitas = $r['KODE SKPD'] . '|' . $r['KODE SUB UNIT'];
            $petaEntitas[$kunciEntitas] ??= $this->petakanEntitas($r['KODE SKPD'], $r['NAMA SKPD'], $r['KODE SUB UNIT'], $r['NAMA SUB UNIT']);
            $entitas = $petaEntitas[$kunciEntitas];

            if (is_string($entitas)) {
                if ($this->istimewa()) {
                    $this->catatTolak($entitas, $r);
                } else {
                    $this->laporan['baris_di_luar_wewenang']++;
                }
                continue;
            }

            if (! $this->dalamWewenang($entitas[0], $entitas[1])) {
                $this->laporan['baris_di_luar_wewenang']++;
                continue;
            }

            $this->laporan['baris_diproses']++;
            $kunci = implode('|', [$entitas[0], $entitas[1], $r['TAHUN'], $r['KODE SUB KEGIATAN'], $r['KODE REKENING'], $r['KODE SUMBER DANA']]);
            $grup[$kunci]['entitas'] = $entitas;
            $grup[$kunci]['baris'][] = $r;
        }

        foreach ($grup as $g) {
            $this->prosesGrup($g['entitas'][0], $g['entitas'][1], $g['baris'], $ssh);
        }
    }

    private function catatTolak(string $alasan, array $r): void
    {
        $k = $alasan;
        $this->laporan['ditolak'][$k] ??= ['alasan' => $alasan, 'baris' => 0, 'pagu' => 0];
        $this->laporan['ditolak'][$k]['baris']++;
        $this->laporan['ditolak'][$k]['pagu'] += (float) $r['PAGU'];
    }

    private function prosesGrup(int $opdId, ?int $ukId, array $baris, array $ssh): void
    {
        $h = $baris[0];
        $tahun = (string) $h['TAHUN'];

        // ── Master (auto-buat, tidak menimpa) ──
        $fungsiId = $this->master('fungsi_anggaran', ['kode' => $h['KODE URUSAN']], ['nama' => $h['NAMA URUSAN']], 'Urusan');
        $urusanId = $this->master('urusan_anggaran', ['fungsi_id' => $fungsiId, 'kode' => $h['KODE BIDANG URUSAN']], ['nama' => $h['NAMA BIDANG URUSAN']], 'Bidang Urusan');
        $programId = $this->master('program_anggaran', ['opd_id' => $opdId, 'urusan_id' => $urusanId, 'kode' => $h['KODE PROGRAM']], ['nama' => $h['NAMA PROGRAM']], 'Program');
        $kegiatanId = $this->master('kegiatan_anggaran', ['opd_id' => $opdId, 'program_id' => $programId, 'kode' => $h['KODE KEGIATAN']], ['nama' => $h['NAMA KEGIATAN']], 'Kegiatan');
        $subKegiatanId = $this->master('sub_kegiatan_anggaran', ['kegiatan_id' => $kegiatanId, 'opd_id' => $opdId, 'kode' => $h['KODE SUB KEGIATAN']], ['nama' => $h['NAMA SUB KEGIATAN']], 'Sub Kegiatan');
        $sumberDanaId = $this->master('sumber_dana', ['kode' => $h['KODE SUMBER DANA']], ['nama' => mb_substr($h['NAMA SUMBER DANA'], 0, 150)], 'Sumber Dana');
        $rekeningId = $this->rekening($h['KODE REKENING'], $h['NAMA REKENING']);

        // ── RKA sudah ada? lewati seluruh grup ──
        $ada = DB::table('rencana_anggaran')
            ->where('tahun_anggaran', $tahun)->where('opd_id', $opdId)
            ->where('unit_kerja_id', $ukId)
            ->where('sub_kegiatan_id', $subKegiatanId)->where('kode_anggaran_id', $rekeningId)->where('sumber_dana_id', $sumberDanaId)
            ->exists();

        if ($ada) {
            $this->laporan['rka_dilewati']++;
            $this->laporan['detail_dilewati'] += count($baris);

            return;
        }

        // ── Detail: gabung barang yg sama dalam 1 RKA (unik per barang) ──
        $detail = [];
        foreach ($baris as $r) {
            $kodeBarang = (string) $r['KODE STANDAR HARGA'];
            $pagu = (float) $r['PAGU'];
            $s = $ssh[$kodeBarang] ?? null;
            $harga = $s ? (float) $s['HARGA SATUAN'] : 0.0;
            $punyaHarga = $harga > 0;

            // Kelompok = 17 karakter pertama kode standar harga (di file asli rumus =LEFT(Y,17)); nama dari sheet ssh.
            $kodeKelompok = substr($kodeBarang, 0, 17);
            $jenisId = $this->master('jenis_barang', ['kode' => $kodeKelompok], ['nama' => mb_substr($s['URAIAN KELOMPOK BARANG'] ?? $this->kelompokSsh[$kodeKelompok] ?? $kodeKelompok, 0, 255)], 'Jenis Barang');
            $barangId = $this->master('barang', ['kode' => $kodeBarang], [
                'jenis_barang_id' => $jenisId,
                'nama' => mb_substr($s['URAIAN BARANG'] ?? $r['NAMA STANDAR HARGA'], 0, 255),
                'satuan' => $s && $s['SATUAN'] !== '' ? mb_substr($s['SATUAN'], 0, 30) : null,
                'spesifikasi' => $s && $s['SPESIFIKASI'] !== '' ? mb_substr($s['SPESIFIKASI'], 0, 255) : null,
                'harga' => $punyaHarga ? $harga : 0,
            ], 'Barang');

            if (! $punyaHarga) {
                $this->laporan['tanpa_harga'][] = ['kode' => $kodeBarang, 'nama' => $r['NAMA STANDAR HARGA'], 'pagu' => $pagu, 'sub_kegiatan' => $r['KODE SUB KEGIATAN']];
            }

            $d = &$detail[$barangId];
            $d['pagu'] = ($d['pagu'] ?? 0) + $pagu;
            $d['harga'] = $punyaHarga ? $harga : null;
            unset($d);
        }

        $totalPagu = array_sum(array_column($detail, 'pagu'));

        $ppk = DB::table('data_pengurus_pekerjaan')->where('opd_id', $opdId)->where('unit_kerja_id', $ukId)->where('jabatan', 'ppk')->value('pegawai_id');
        if (! $ppk) {
            $this->laporan['rka_tanpa_ppk']++;
        }

        $rkaId = DB::table('rencana_anggaran')->insertGetId([
            'no_rka' => $this->noRkaBaru($opdId, $tahun),
            'tahun_anggaran' => $tahun,
            'opd_id' => $opdId,
            'unit_kerja_id' => $ukId,
            'sub_kegiatan_id' => $subKegiatanId,
            'kode_anggaran_id' => $rekeningId,
            'sumber_dana_id' => $sumberDanaId,
            'pagu_anggaran' => $totalPagu,
            'total_rincian' => $totalPagu,
            'nilai_pagu_revisi' => 0,
            'rincian_bulanan' => json_encode(array_fill(0, 12, 0)),
            'pptk_id' => $ppk ?: null,
            'status' => 'draft',
            'riwayat_import_id' => $this->riwayatId,
            'dibuat_oleh' => $this->user?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $now = now();
        $rows = [];
        foreach ($detail as $barangId => $d) {
            $kuantitas = $d['harga'] ? round($d['pagu'] / $d['harga'], 2) : 1;
            $rows[] = [
                'rencana_anggaran_id' => $rkaId,
                'barang_id' => $barangId,
                'kuantitas' => $kuantitas,
                'kuantitas_dipesan' => 0,
                'harga_satuan' => $d['harga'] ?: $d['pagu'],
                'subtotal' => $d['pagu'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 500) as $potong) {
            DB::table('rencana_anggaran_detail')->insert($potong);
        }

        $this->laporan['rka_dibuat']++;
        $this->laporan['detail_dibuat'] += count($rows);
        $this->laporan['total_pagu_dibuat'] += $totalPagu;
    }

    private function noRkaBaru(int $opdId, string $tahun): string
    {
        $kodeOpd = $this->opdSemua[$opdId]->kode ?? 'OPD';
        $kunci = "{$opdId}|{$tahun}";
        $this->noRkaCounter[$kunci] ??= DB::table('rencana_anggaran')->where('tahun_anggaran', $tahun)->where('opd_id', $opdId)->count();

        do {
            $this->noRkaCounter[$kunci]++;
            $no = "{$tahun}.{$kodeOpd}." . str_pad((string) $this->noRkaCounter[$kunci], 4, '0', STR_PAD_LEFT);
        } while (DB::table('rencana_anggaran')->where('no_rka', $no)->exists());

        return $no;
    }

    // ─── Master upsert (cache) ──────────────────────────────────────────

    private function master(string $tabel, array $kunci, array $nilai, string $label): int
    {
        $ck = $tabel . '|' . json_encode($kunci);
        if (isset($this->cacheMaster[$ck])) {
            return $this->cacheMaster[$ck];
        }

        $id = DB::table($tabel)->where($kunci)->value('id');
        if (! $id) {
            $id = DB::table($tabel)->insertGetId($kunci + $nilai + ['status_aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
            $this->laporan['master_baru'][$label] = ($this->laporan['master_baru'][$label] ?? 0) + 1;
        }

        return $this->cacheMaster[$ck] = (int) $id;
    }

    /** Rekening 6 level: tiap level kodenya = prefix lengkap ("5", "5.1", "5.1.02", ...). */
    private function rekening(string $kode, string $nama): int
    {
        $bagian = explode('.', $kode);
        $indukId = null;
        $prefix = '';

        foreach ($bagian as $i => $b) {
            $prefix = $prefix === '' ? $b : "{$prefix}.{$b}";
            $daun = $i === count($bagian) - 1;
            $ck = 'kode_anggaran|' . $prefix;

            if (! isset($this->cacheMaster[$ck])) {
                $id = DB::table('kode_anggaran')->where('induk_id', $indukId)->where('kode', $prefix)->value('id');
                if (! $id) {
                    $id = DB::table('kode_anggaran')->insertGetId([
                        'induk_id' => $indukId,
                        'level' => $i + 1,
                        'kode' => $prefix,
                        // File SIPD hanya memuat nama level TERAKHIR; induk diberi nama sementara = kodenya.
                        'nama' => mb_substr($daun ? $nama : $prefix, 0, 255),
                        'status_aktif' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $label = $daun ? 'Rekening (Kode Anggaran)' : 'Rekening induk (nama sementara)';
                    $this->laporan['master_baru'][$label] = ($this->laporan['master_baru'][$label] ?? 0) + 1;
                }
                $this->cacheMaster[$ck] = (int) $id;
            }
            $indukId = $this->cacheMaster[$ck];
        }

        return $indukId;
    }
}
