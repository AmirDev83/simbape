<?php

namespace App\Livewire\GantiKredensial;

use App\Services\UserActivityLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

/**
 * Paksa ganti username+password saat login pertama (keputusan user
 * 2026-08-07: akun baru default username & password = NIP pegawai, wajib
 * diganti sebelum bisa pakai aplikasi). Ditegakkan via middleware
 * `credentials.fresh` (App\Http\Middleware\EnsureCredentialsChanged) yang
 * membungkus semua route ber-auth, jadi halaman ini adalah SATU-SATUNYA
 * tempat pengguna bisa mendarat selama `wajib_ganti_kredensial=true`.
 */
class Index extends Component
{
    public string $username = '';

    public string $password_baru = '';

    public string $password_baru_confirmation = '';

    public function mount(): void
    {
        $this->username = auth()->user()->username;
    }

    public function simpan(): void
    {
        $pengguna = auth()->user();

        $this->validate([
            'username' => 'required|string|max:50|unique:pengguna,username,' . $pengguna->id,
            'password_baru' => ['required', 'string', 'min:8', 'confirmed', function ($atribut, $nilai, $gagal) use ($pengguna) {
                if (Hash::check($nilai, $pengguna->password)) {
                    $gagal('Password baru tidak boleh sama dengan password sementara.');
                }
            }],
        ], [], ['password_baru' => 'Password Baru']);

        DB::table('pengguna')->where('id', $pengguna->id)->update([
            'username' => $this->username,
            'password' => Hash::make($this->password_baru),
            'wajib_ganti_kredensial' => false,
            'updated_at' => now(),
        ]);

        UserActivityLogger::log('ubah', 'administrator', 'pengguna', 'Mengganti username & password sendiri (wajib saat login pertama).', 'Pengguna', $pengguna->id, $this->username);

        session()->flash('success', 'Username & password berhasil diganti. Silakan lanjutkan.');

        $this->redirect(route('modules.index'), navigate: false);
    }

    public function render()
    {
        return view('livewire.ganti-kredensial.index')->layout('layouts.guest');
    }
}
