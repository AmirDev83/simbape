<?php

namespace App\Livewire\Persediaan\StrukturAnggaran;

use App\Livewire\Concerns\PakaiOpdAktif;
use App\Models\FungsiAnggaran;
use App\Models\KegiatanAnggaran;
use App\Models\Opd;
use App\Models\ProgramAnggaran;
use App\Models\SubKegiatanAnggaran;
use App\Models\UrusanAnggaran;
use App\Services\UserActivityLogger;
use App\Livewire\Concerns\ChecksMenuAction;
use Illuminate\Database\QueryException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Struktur Anggaran — rantai 5 tabel berjenjang Urusan → Bidang Urusan →
 * Program → Kegiatan → Sub Kegiatan, PERSISTEN lintas tahun, per-OPD.
 *
 * ⚠️ Dirombak dari "input berjenjang" (1 halaman dinamis, navigasi
 * breadcrumb pindah level) jadi "TREE 1 HALAMAN" (2026-08-09, dikonfirmasi
 * user): semua 5 level tampil SEKALIGUS dgn indentasi, expand/collapse per
 * node (Alpine, murni client-side -- data 1 OPD dimuat sekaligus krn sudah
 * dibuktikan bounded/gak sampai ribuan baris, beda dgn Rekening yg tetap
 * flat krn datanya nasional & bisa ribuan). Tombol "+" di tiap baris buka
 * modal tambah-anak LANGSUNG di situ (gak perlu pindah halaman/drill).
 * Alasan ganti: user keberatan "1 Urusan bisa banyak Program/Kegiatan
 * tapi cuma kelihatan 1 level pas navigasi" -- tree jaga konteks penuh
 * selalu kelihatan.
 *
 * Validasi "gak bisa hapus kalau masih dipakai anak" TETAP SAMA (sudah
 * ada dari desain lama, cuma dipindahkan ke sini) -- dicek eksplisit lagi
 * ke user 2026-08-09 dan dikonfirmasi memang sudah benar sebelumnya.
 *
 * Label level 1/2 = "Urusan"/"Bidang Urusan" (bukan nama model
 * `FungsiAnggaran`/`UrusanAnggaran` yg SENGAJA tidak diubah -- lihat FSD
 * §9 v3.21 soal alasan penamaan ini).
 *
 * ⚠️ Level 1 (Urusan) & 2 (Bidang Urusan) GLOBAL, bukan per-OPD (2026-08-09,
 * susulan) -- itu klasifikasi nasional baku (Permendagri 90/2019), sama
 * persis di semua OPD, TIDAK boleh diketik ulang beda2 tiap OPD (rawan
 * typo/inkonsisten antar OPD, dan cuma buang waktu operator). Level 3-5
 * (Program/Kegiatan/Sub Kegiatan) TETAP per-OPD -- itu rencana kerja milik
 * OPD masing2 sungguhan. Makanya banyak method di bawah cabang `$level >= 3`
 * utk nentuin perlu opd_id atau tidak.
 */
class Index extends Component
{
    use PakaiOpdAktif;

    use ChecksMenuAction;

    public $opdId = null;

    public $search = '';
    public $isModalOpen = false;

    public $addLevel;
    public $addParentId;
    public $editId;
    public $editLevel;
    public $kode;
    public $nama;
    public $status_aktif = true;

    public function render()
    {
        $user = auth()->user();
        $istimewa = $user->isSuperAdmin() || $user->isAdmin();
        $uptBlocked = (bool) $user->unitKerjaScopeId();

        if (! $istimewa) {
            $this->opdId = $user->pegawai?->opd_id;
        }

        // Urusan & Bidang Urusan GLOBAL -- selalu dimuat apa pun status OPD
        // (lihat doc-comment class).
        $urusanList = FungsiAnggaran::orderBy('kode')->get();
        $bidangUrusanAll = UrusanAnggaran::orderBy('kode')->get();

        $programByBidang = collect();
        $kegiatanByProgram = collect();
        $subKegiatanByKegiatan = collect();
        $expandKeys = [];

        if ($this->search) {
            // Naik dari tiap match ke leluhurnya satu2 (bukan nested closure
            // yg susah dibaca) -- kumpulin dulu SEMUA id per level yg "harus
            // tetap kelihatan" (baik krn dia sendiri cocok, ATAU py keturunan
            // yg cocok), baru filter listnya pakai kumpulan id itu.
            $needle = mb_strtolower($this->search);
            $cocok = fn ($m) => str_contains(mb_strtolower($m->kode), $needle) || str_contains(mb_strtolower($m->nama), $needle);

            $keepBidangId = $bidangUrusanAll->filter($cocok)->pluck('id')->all();
            $keepUrusanId = $urusanList->filter($cocok)->pluck('id')->all();

            if (! $uptBlocked && $this->opdId) {
                $programAll = ProgramAnggaran::where('opd_id', $this->opdId)->orderBy('kode')->get();
                $kegiatanAll = KegiatanAnggaran::where('opd_id', $this->opdId)->orderBy('kode')->get();
                $subKegiatanAll = SubKegiatanAnggaran::where('opd_id', $this->opdId)->orderBy('kode')->get();

                $keepSubKegId = $subKegiatanAll->filter($cocok)->pluck('id')->all();
                $keepKegiatanId = $kegiatanAll->filter($cocok)->pluck('id')->all();
                $keepProgramId = $programAll->filter($cocok)->pluck('id')->all();

                // Naikkan tiap match ke leluhurnya, tandai expand + tambah ke "keep"
                foreach ($subKegiatanAll->whereIn('id', $keepSubKegId) as $m) {
                    $expandKeys[] = "kegiatan-{$m->kegiatan_id}";
                    $keepKegiatanId[] = $m->kegiatan_id;
                }
                foreach ($kegiatanAll->whereIn('id', $keepKegiatanId)->unique('id') as $m) {
                    $expandKeys[] = "program-{$m->program_id}";
                    $keepProgramId[] = $m->program_id;
                }
                foreach ($programAll->whereIn('id', $keepProgramId)->unique('id') as $m) {
                    $expandKeys[] = "bidang-{$m->urusan_id}";
                    $keepBidangId[] = $m->urusan_id;
                }

                $programAll = $programAll->whereIn('id', array_unique($keepProgramId));
                $kegiatanAll = $kegiatanAll->whereIn('id', array_unique($keepKegiatanId));
                $subKegiatanAll = $subKegiatanAll->whereIn('id', array_unique($keepSubKegId));

                $programByBidang = $programAll->groupBy('urusan_id');
                $kegiatanByProgram = $kegiatanAll->groupBy('program_id');
                $subKegiatanByKegiatan = $subKegiatanAll->groupBy('kegiatan_id');
            }

            foreach ($bidangUrusanAll->whereIn('id', array_unique($keepBidangId)) as $m) {
                $expandKeys[] = "urusan-{$m->fungsi_id}";
                $keepUrusanId[] = $m->fungsi_id;
            }

            $urusanList = $urusanList->whereIn('id', array_unique($keepUrusanId));
            $bidangUrusanAll = $bidangUrusanAll->whereIn('id', array_unique($keepBidangId));
        } elseif (! $uptBlocked && $this->opdId) {
            $programAll = ProgramAnggaran::where('opd_id', $this->opdId)->orderBy('kode')->get();
            $kegiatanAll = KegiatanAnggaran::where('opd_id', $this->opdId)->orderBy('kode')->get();
            $subKegiatanAll = SubKegiatanAnggaran::where('opd_id', $this->opdId)->orderBy('kode')->get();

            $programByBidang = $programAll->groupBy('urusan_id');
            $kegiatanByProgram = $kegiatanAll->groupBy('program_id');
            $subKegiatanByKegiatan = $subKegiatanAll->groupBy('kegiatan_id');
        }

        $bidangUrusanByUrusan = $bidangUrusanAll->groupBy('fungsi_id');

        return view('livewire.persediaan.struktur-anggaran.index', [
            'istimewa' => $istimewa,
            'uptBlocked' => $uptBlocked,
            'opds' => Opd::where('status_aktif', true)->orderBy('nama')->get(),
            'opdTerpilih' => $this->opdId ? Opd::find($this->opdId) : null,
            'urusanList' => $urusanList,
            'bidangUrusanByUrusan' => $bidangUrusanByUrusan,
            'programByBidang' => $programByBidang,
            'kegiatanByProgram' => $kegiatanByProgram,
            'subKegiatanByKegiatan' => $subKegiatanByKegiatan,
            'expandKeys' => array_values(array_unique($expandKeys)),
            'labelLevel' => self::LABEL_LEVEL,
        ])->layout('layouts.app');
    }

    const LABEL_LEVEL = [1 => 'Urusan', 2 => 'Bidang Urusan', 3 => 'Program', 4 => 'Kegiatan', 5 => 'Sub Kegiatan'];

    public function pilihOpd($id)
    {
        $this->opdId = $id;
        $this->search = '';
    }

    public function bukaTambah($level, $parentId = null)
    {
        $level = (int) $level;

        if (auth()->user()->unitKerjaScopeId()) {
            session()->flash('error', 'Anda tidak memiliki akses untuk mengelola Struktur Anggaran (kewenangan tingkat OPD, bukan UPT).');
            return;
        }

        // Urusan/Bidang Urusan (level 1-2) global, gak butuh OPD dipilih.
        if ($level >= 3 && ! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            return;
        }

        // Induk Nonaktif gak boleh nambah anak baru -- "Nonaktif" harusnya
        // berarti "gak dipakai lagi", tambah anak baru di bawahnya jadi
        // kontradiktif (ditemukan user 2026-08-09 dari screenshot: tombol
        // "+" tetap aktif walau induknya Nonaktif). Guard di backend, bukan
        // cuma sembunyikan tombol di UI -- jaga2 klik langsung/tampering.
        if ($parentId) {
            $indukModel = $this->modelAt($level - 1);
            $induk = $indukModel::find($parentId);
            if ($induk && ! $induk->status_aktif) {
                session()->flash('error', 'Induk berstatus Nonaktif, tidak bisa menambah data baru di bawahnya.');
                return;
            }
        }

        $this->resetFields();
        $this->addLevel = $level;
        $this->addParentId = $parentId;
        $this->kode = $this->sarankanKode($level, $parentId);
        $this->isModalOpen = true;
    }

    /**
     * Kode Bidang Urusan/Program/Kegiatan/Sub Kegiatan di-auto-suggest
     * "{kode induk}.{no urut 3 digit}" -- TETAP field teks biasa yg boleh
     * ditimpa manual. Urusan (level 1, tanpa induk) TETAP diketik manual.
     * Level 1-2 hitung urutan GLOBAL (gak difilter opd_id, kolomnya udah
     * gak ada); level 3+ tetap per-OPD.
     */
    private function sarankanKode(int $level, $parentId): string
    {
        if ($level === 1 || ! $parentId) {
            return '';
        }

        $indukModel = $this->modelAt($level - 1);
        $induk = $indukModel::find($parentId);
        if (! $induk) {
            return '';
        }

        $kolomInduk = $this->kolomIndukAt($level);
        $query = $this->modelAt($level)::where($kolomInduk, $parentId);
        if ($level >= 3) {
            $query->where('opd_id', $this->opdId);
        }
        $urutan = $query->count() + 1;

        return $induk->kode . '.' . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
    }

    public function edit($level, $id)
    {
        $level = (int) $level;
        $model = $this->modelAt($level);
        $item = $level >= 3 ? $model::where('opd_id', $this->opdId)->find($id) : $model::find($id);
        if ($item) {
            $this->resetFields();
            $this->editId = $item->id;
            $this->editLevel = (int) $level;
            $this->addLevel = (int) $level;
            $this->addParentId = $this->kolomIndukAt((int) $level) ? $item->{$this->kolomIndukAt((int) $level)} : null;
            $this->kode = $item->kode;
            $this->nama = $item->nama;
            $this->status_aktif = (bool) $item->status_aktif;
            $this->isModalOpen = true;
        }
    }

    public function store()
    {
        if (auth()->user()->unitKerjaScopeId()) {
            session()->flash('error', 'Anda tidak memiliki akses untuk mengelola Struktur Anggaran.');
            $this->closeModal();
            return;
        }

        if ($this->tolakJikaTidakBoleh($this->editId ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $this->validate([
            'kode' => 'required|string|max:30',
            'nama' => 'required|string|max:255',
        ]);

        $level = (int) ($this->editId ? $this->editLevel : $this->addLevel);

        // Level 1-2 (Urusan/Bidang Urusan) global -- gak py opd_id lagi.
        if ($level >= 3 && ! $this->opdId) {
            session()->flash('error', 'Pilih OPD dulu.');
            $this->closeModal();
            return;
        }

        $data = [
            'kode' => $this->kode,
            'nama' => $this->nama,
            'status_aktif' => $this->status_aktif,
        ];
        if ($level >= 3) {
            $data['opd_id'] = $this->opdId;
        }

        $kolomInduk = $this->kolomIndukAt($level);
        if ($kolomInduk) {
            $data[$kolomInduk] = $this->addParentId;
        }

        $label = self::LABEL_LEVEL[$level];
        $model = $this->modelAt($level);

        try {
            if ($this->editId) {
                $item = $level >= 3 ? $model::where('opd_id', $this->opdId)->find($this->editId) : $model::find($this->editId);
                if (! $item) {
                    session()->flash('error', 'Data tidak ditemukan.');
                    $this->closeModal();
                    return;
                }
                // induk (kolomInduk) SENGAJA tidak ikut diupdate -- dikunci sejak dibuat
                unset($data[$kolomInduk]);
                $item->update($data);
                UserActivityLogger::log('ubah', 'persediaan', 'struktur-anggaran', "Mengubah {$label}: {$this->kode} - {$this->nama}", $label, $item->id, $this->nama);
                session()->flash('success', "{$label} berhasil diperbarui.");
            } else {
                $item = $model::create($data);
                UserActivityLogger::log('tambah', 'persediaan', 'struktur-anggaran', "Menambah {$label}: {$this->kode} - {$this->nama}", $label, $item->id, $this->nama);
                session()->flash('success', "{$label} berhasil ditambahkan.");
            }
        } catch (QueryException $e) {
            // Race condition: 2 operator OPD yg sama entry kode identik hampir
            // bersamaan -- DB UNIQUE constraint yg jadi wasit terakhir. Modal
            // SENGAJA TIDAK ditutup (beda dari error lain di method ini) --
            // ini kesalahan yg gampang diperbaiki user sendiri (ganti kode),
            // nutup modal cuma buang input yg udah diketik & nyembunyiin
            // pesan error di balik modal yg ketutup (keluhan user 2026-08-09:
            // "kalau error kenapa langsung keluar?"). Pakai `addError()` biar
            // pesannya nempel LANGSUNG di field Kode (sama pola @error yg
            // sudah ada), bukan cuma banner session di belakang modal.
            if ($e->getCode() === '23000') {
                $this->addError('kode', "Kode ini sudah ada di level yang sama (kemungkinan baru saja ditambahkan operator lain). Ganti kode atau cek ulang daftarnya.");
                return;
            }
            throw $e;
        }

        $this->closeModal();
    }

    public function delete($level, $id)
    {
        $level = (int) $level;

        if (auth()->user()->unitKerjaScopeId()) {
            session()->flash('error', 'Anda tidak memiliki akses untuk mengelola Struktur Anggaran.');
            return;
        }

        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        $model = $this->modelAt($level);
        $item = $level >= 3 ? $model::where('opd_id', $this->opdId)->find($id) : $model::find($id);
        if (! $item) {
            session()->flash('error', 'Data tidak ditemukan.');
            return;
        }

        $childRelation = match ($level) {
            1 => 'urusan', 2 => 'program', 3 => 'kegiatan', 4 => 'subKegiatan', 5 => null,
        };

        if ($childRelation && $item->{$childRelation}()->exists()) {
            session()->flash('error', 'Tidak dapat dihapus karena masih memiliki data di bawahnya. Hapus dulu semua data turunannya.');
            return;
        }

        $label = self::LABEL_LEVEL[$level];

        $item->delete();
        UserActivityLogger::log('hapus', 'persediaan', 'struktur-anggaran', "Menghapus {$label}: {$item->kode} - {$item->nama}", $label, $id, $item->nama);
        session()->flash('success', "{$label} berhasil dihapus.");
    }

    private function modelAt(int $level): string
    {
        return match ($level) {
            1 => FungsiAnggaran::class,
            2 => UrusanAnggaran::class,
            3 => ProgramAnggaran::class,
            4 => KegiatanAnggaran::class,
            5 => SubKegiatanAnggaran::class,
        };
    }

    private function kolomIndukAt(int $level): ?string
    {
        return match ($level) {
            1 => null,
            2 => 'fungsi_id',
            3 => 'urusan_id',
            4 => 'program_id',
            5 => 'kegiatan_id',
        };
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->addLevel = null;
        $this->addParentId = null;
        $this->editId = null;
        $this->editLevel = null;
        $this->kode = '';
        $this->nama = '';
        $this->status_aktif = true;
    }
}
