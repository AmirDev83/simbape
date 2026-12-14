<?php

namespace App\Livewire\Administrator\Pengguna;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use App\Models\Level;
use App\Livewire\Administrator\Level\Index as LevelIndex;
use App\Livewire\Concerns\ChecksMenuAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Services\UserActivityLogger;

class Index extends Component
{
    use WithPagination, ChecksMenuAction;

    /** Username akun sistem/developer yang disembunyikan dari daftar Pengguna. */
    private const AKUN_SISTEM = ['programmer'];

    public $search = '';
    public $isModalOpen = false;
    public $isResetModalOpen = false;

    // Form fields
    public $pengguna_id;
    public $username;
    public $email;
    public $pegawai_id;
    public $pegawaiNamaTerpilih = '';
    public $pegawaiNipTerpilih = '';
    public $level_id;
    public $status_aktif = true;
    public $password;
    public $password_confirmation;

    // For reset password
    public $resetPenggunaId;
    public $resetPenggunaName;
    public $newPassword;
    public $newPasswordConfirmation;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = DB::table('pengguna')
            ->leftJoin('pegawai', 'pengguna.pegawai_id', '=', 'pegawai.id')
            ->leftJoin('level', 'pengguna.level_id', '=', 'level.id')
            ->select('pengguna.*', 'pegawai.nama as nama_pegawai', 'pegawai.nip as nip_pegawai', 'level.nama as nama_level', 'level.tipe_scope')
            ->where(function($q) {
                $q->where('pengguna.username', 'like', '%' . $this->search . '%')
                  ->orWhere('pengguna.email', 'like', '%' . $this->search . '%')
                  ->orWhere('pegawai.nama', 'like', '%' . $this->search . '%');
            });

        auth()->user()->applyScope($query, 'pegawai.opd_id', 'pegawai.unit_kerja_id');

        // Akun sistem/developer (keputusan user 2026-11-12) tidak ditampilkan
        // di daftar siapa pun -- bukan akun pegawai yg dikelola lewat sini.
        $query->whereNotIn('pengguna.username', self::AKUN_SISTEM);

        $penggunas = $query->orderBy('pengguna.username')->paginate(10);

        return view('livewire.administrator.pengguna.index', [
            'penggunas' => $penggunas,
            // Data Pengguna cuma boleh 3 level inti (Super Admin/Admin/
            // Operator) -- 5 level bisnis (Pengguna Anggaran dkk) BUKAN
            // level login, itu jabatan transaksi terpisah yg diterapkan
            // per-dokumen di Order/Penyaluran Barang, bukan di sini
            // (keputusan user 2026-08-08, lihat FSD §7.2/§9 v3.5).
            'levels' => Level::whereIn('nama', LevelIndex::LEVEL_INTI)->orderBy('nama')->get(),
        ])->layout('layouts.app');
    }

    #[On('pegawai-dipilih')]
    public function pegawaiDipilih($pegawaiId, $nama): void
    {
        $this->pegawai_id = $pegawaiId;
        $this->pegawaiNamaTerpilih = $nama;
        $this->pegawaiNipTerpilih = DB::table('pegawai')->where('id', $pegawaiId)->value('nip');

        // Default username & password akun baru = NIP (keputusan user
        // 2026-08-07) -- cuma pas TAMBAH pengguna baru, jangan timpa
        // username/password akun yg sudah ada cuma krn admin ganti pegawai
        // yg terhubung saat edit.
        if (! $this->pengguna_id && $this->pegawaiNipTerpilih) {
            $this->username = $this->pegawaiNipTerpilih;
            $this->password = $this->pegawaiNipTerpilih;
            $this->password_confirmation = $this->pegawaiNipTerpilih;
        }
    }

    public function create()
    {
        $this->resetFields();
        $this->isModalOpen = true;
    }

    public function edit($id)
    {
        $pengguna = $this->findInScope($id);
        if ($pengguna) {
            $this->pengguna_id    = $pengguna->id;
            $this->username       = $pengguna->username;
            $this->email          = $pengguna->email;
            $this->pegawai_id     = $pengguna->pegawai_id;
            if ($pengguna->pegawai_id) {
                $pegawai = DB::table('pegawai')->find($pengguna->pegawai_id);
                $this->pegawaiNamaTerpilih = $pegawai->nama ?? '';
                $this->pegawaiNipTerpilih  = $pegawai->nip ?? '';
            }
            $this->level_id       = $pengguna->level_id;
            $this->status_aktif   = (bool) $pengguna->status_aktif;
            $this->password       = '';
            $this->password_confirmation = '';
            $this->isModalOpen    = true;
        }
    }

    /**
     * Ambil baris pengguna hanya kalau di dalam cakupan OPD/UPT milik user
     * yang login (FSD §1.3a) — dipakai di semua aksi (edit/toggle/reset/
     * delete), bukan cuma daftar, supaya non-super-admin/admin tidak bisa
     * mengutak-atik pengguna OPD/UPT lain lewat parameter Livewire yang
     * dimanipulasi manual.
     */
    private function findInScope($id)
    {
        $query = DB::table('pengguna')
            ->leftJoin('pegawai', 'pengguna.pegawai_id', '=', 'pegawai.id')
            ->select('pengguna.*')
            ->where('pengguna.id', $id);

        // Admin (bypass_scope) lolos applyScope, jadi akun Super Admin harus
        // dikecualikan eksplisit supaya tidak bisa direset/dinonaktifkan/dihapus.
        if (! auth()->user()->isSuperAdmin()) {
            $query->whereNotIn('pengguna.level_id', Level::where('tipe_scope', 'bypass_total')->pluck('id'));
        }

        auth()->user()->applyScope($query, 'pegawai.opd_id', 'pegawai.unit_kerja_id');

        return $query->first();
    }

    public function store()
    {
        if ($this->tolakJikaTidakBoleh($this->pengguna_id ? 'boleh_ubah' : 'boleh_tambah')) {
            $this->closeModal();
            return;
        }

        $usernameRule = 'required|string|max:50|unique:pengguna,username';
        $emailRule    = 'nullable|email|max:100|unique:pengguna,email';
        $passwordRule = 'required|string|min:8|confirmed';

        if ($this->pengguna_id) {
            $usernameRule .= ',' . $this->pengguna_id;
            $emailRule    .= ',' . $this->pengguna_id;
            $passwordRule  = 'nullable|string|min:8|confirmed';

            // Non-super-admin cuma boleh ubah pengguna di OPD-nya sendiri (FSD §1.3)
            if (! $this->findInScope($this->pengguna_id)) {
                session()->flash('error', 'Anda tidak memiliki akses ke pengguna ini.');
                $this->closeModal();
                return;
            }
        }

        $user = auth()->user();
        $opdScope = $user->opdScopeId();
        $unitKerjaScope = $user->unitKerjaScopeId();

        $this->validate([
            'username'   => $usernameRule,
            'email'      => $emailRule,
            'pegawai_id' => [
                'nullable',
                'exists:pegawai,id',
                // Non-super-admin/admin cuma boleh hubungkan ke pegawai di
                // OPD/UPT-nya sendiri (FSD §1.3a) — UPT-scoped WAJIB pegawai
                // dgn unit_kerja_id yg sama persis (bukan cuma OPD induk
                // yg sama), OPD-scoped WAJIB pegawai opd_id sama DAN TIDAK
                // terikat UPT manapun (exclude staf UPT di bawah OPD itu).
                function ($attribute, $value, $fail) use ($opdScope, $unitKerjaScope) {
                    if (! $value) {
                        return;
                    }

                    $pegawai = DB::table('pegawai')->where('id', $value)->first();

                    if ($unitKerjaScope && $pegawai?->unit_kerja_id != $unitKerjaScope) {
                        $fail('Pegawai yang dipilih bukan dari UPT Anda.');
                    } elseif ($opdScope && (! $unitKerjaScope) && ($pegawai?->opd_id != $opdScope || $pegawai?->unit_kerja_id)) {
                        $fail('Pegawai yang dipilih bukan dari OPD Anda.');
                    }
                },
            ],
            'level_id'   => 'required|exists:level,id',
            'password'   => $passwordRule,
        ]);

        // Cuma Super Admin yang boleh menetapkan level bypass_total/
        // bypass_scope (Super Admin/Admin) ke pengguna lain -- level
        // 'scoped' (Operator + level bisnis) boleh ditetapkan siapa pun
        // yg punya akses ke halaman ini, krn tidak menaikkan cakupan data.
        // 2026-11-12: selain Super Admin TIDAK ADA pilihan level -- akun baru
        // SELALU Operator, dan saat mengedit akun yg sudah ada levelnya tidak
        // diubah (dikembalikan dari DB, bukan dari input form).
        if (! auth()->user()->isSuperAdmin()) {
            $this->level_id = $this->pengguna_id
                ? DB::table('pengguna')->where('id', $this->pengguna_id)->value('level_id')
                : Level::where('nama', 'Operator')->value('id');
        }

        // Guard backend jaga-jaga kalau ada manipulasi wire:model -- dropdown
        // di form sudah dibatasi ke LEVEL_INTI, tapi tetap ditegakkan di sini
        // juga (bukan cuma UI), krn 5 level bisnis bukan level login lagi.
        $levelDipilih = Level::find($this->level_id);
        if ($levelDipilih && ! in_array($levelDipilih->nama, LevelIndex::LEVEL_INTI, true)) {
            $this->level_id = Level::where('nama', 'Operator')->value('id');
        }

        $data = [
            'username'      => $this->username,
            'email'         => $this->email ?: null,
            'pegawai_id'    => $this->pegawai_id ?: null,
            'level_id'      => $this->level_id,
            'status_aktif'  => $this->status_aktif,
            'updated_at'    => now(),
        ];

        if ($this->password) {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->pengguna_id) {
            DB::table('pengguna')->where('id', $this->pengguna_id)->update($data);
            UserActivityLogger::log('ubah', 'administrator', 'pengguna', "Mengubah pengguna: {$this->username}", 'Pengguna', $this->pengguna_id, $this->username);
            session()->flash('success', 'Data pengguna berhasil diperbarui.');
        } else {
            // Akun baru wajib ganti username+password saat login pertama
            // (keputusan user 2026-08-07) -- ditegakkan via middleware
            // EnsureCredentialsChanged, bukan cuma anjuran di UI.
            $data['wajib_ganti_kredensial'] = true;
            $data['created_at'] = now();
            $id = DB::table('pengguna')->insertGetId($data);
            UserActivityLogger::log('tambah', 'administrator', 'pengguna', "Menambah pengguna baru: {$this->username}", 'Pengguna', $id, $this->username);
            session()->flash('success', 'Pengguna baru berhasil ditambahkan.');
        }

        $this->closeModal();
    }

    public function toggleStatus($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            return;
        }

        $pengguna = $this->findInScope($id);
        if ($pengguna) {
            $statusBaru = !$pengguna->status_aktif;
            DB::table('pengguna')->where('id', $id)->update([
                'status_aktif' => $statusBaru,
                'updated_at' => now(),
            ]);
            UserActivityLogger::log('ubah', 'administrator', 'pengguna', ($statusBaru ? 'Mengaktifkan' : 'Menonaktifkan')." pengguna: {$pengguna->username}", 'Pengguna', $id, $pengguna->username);
            session()->flash('success', 'Status pengguna berhasil diubah.');
        }
    }

    public function confirmReset($id, $name)
    {
        $this->resetPenggunaId   = $id;
        $this->resetPenggunaName = $name;
        $this->newPassword       = '';
        $this->newPasswordConfirmation = '';
        $this->isResetModalOpen  = true;
    }

    public function resetPassword()
    {
        if ($this->tolakJikaTidakBoleh('boleh_ubah')) {
            $this->closeResetModal();
            return;
        }

        if (! $this->findInScope($this->resetPenggunaId)) {
            session()->flash('error', 'Anda tidak memiliki akses ke pengguna ini.');
            $this->closeResetModal();
            return;
        }

        $this->validate([
            'newPassword' => 'required|string|min:8|confirmed',
        ], [], ['newPassword' => 'Password Baru', 'newPassword_confirmation' => 'Konfirmasi Password']);

        DB::table('pengguna')->where('id', $this->resetPenggunaId)->update([
            'password'   => Hash::make($this->newPassword),
            'updated_at' => now(),
        ]);

        UserActivityLogger::log('ubah', 'administrator', 'pengguna', "Mereset password pengguna: {$this->resetPenggunaName}", 'Pengguna', $this->resetPenggunaId, $this->resetPenggunaName);
        session()->flash('success', 'Password pengguna berhasil direset.');
        $this->closeResetModal();
    }

    public function closeResetModal()
    {
        $this->isResetModalOpen = false;
        $this->resetPenggunaId = null;
        $this->resetPenggunaName = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
    }

    public function delete($id)
    {
        if ($this->tolakJikaTidakBoleh('boleh_hapus')) {
            return;
        }

        // Prevent deleting own account
        if (auth()->id() == $id) {
            session()->flash('error', 'Anda tidak dapat menghapus akun sendiri.');
            return;
        }

        $pengguna = $this->findInScope($id);
        if (! $pengguna) {
            session()->flash('error', 'Anda tidak memiliki akses ke pengguna ini.');
            return;
        }

        DB::table('pengguna')->where('id', $id)->delete();
        UserActivityLogger::log('hapus', 'administrator', 'pengguna', "Menghapus pengguna: {$pengguna->username}", 'Pengguna', $id, $pengguna->username);
        session()->flash('success', 'Pengguna berhasil dihapus.');
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetFields();
        $this->resetValidation();
    }

    private function resetFields()
    {
        $this->pengguna_id    = null;
        $this->username       = '';
        $this->email          = '';
        $this->pegawai_id     = null;
        $this->pegawaiNamaTerpilih = '';
        $this->pegawaiNipTerpilih  = '';
        $this->level_id       = Level::where('nama', 'Operator')->value('id');
        $this->status_aktif   = true;
        $this->password       = '';
        $this->password_confirmation = '';
    }
}
