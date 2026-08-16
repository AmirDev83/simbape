<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\UserActivityLogger;

class AuthController extends Controller
{
    public function login()
    {
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required'],
            'year'     => ['required', 'digits:4']
        ]);

        $login = $credentials['login'];
        $password = $credentials['password'];
        $year = $credentials['year'];

        // Cari pengguna berdasarkan username atau NIP pegawai
        $pengguna = \App\Models\Pengguna::where('username', $login)
            ->orWhereHas('pegawai', function($q) use ($login) {
                $q->where('nip', $login);
            })->first();

        if ($pengguna && $pengguna->status_aktif && \Illuminate\Support\Facades\Hash::check($password, $pengguna->password)) {
            Auth::login($pengguna);

            $request->session()->regenerate();

            // Simpan tahun anggaran ke session
            $request->session()->put('active_year', $year);

            UserActivityLogger::log(
                aksi: 'masuk',
                keterangan: 'Berhasil masuk ke aplikasi.',
            );

            // Redirect ke selector modul
            return redirect()->intended(route('modules.index'));
        }

        return back()->withErrors([
            'login' => 'NIP/Username atau Password tidak cocok dengan data kami, atau akun tidak aktif.',
        ])->onlyInput('login', 'year');
    }

    public function logout(Request $request)
    {
        UserActivityLogger::log(
            aksi: 'keluar',
            keterangan: 'Keluar dari aplikasi.',
        );

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
