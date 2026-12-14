<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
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

        // Batasi brute force: 5 percobaan gagal per kombinasi login+IP per menit
        $throttleKey = \Illuminate\Support\Str::lower($login) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $detik = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'login' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik.",
            ])->onlyInput('login', 'year');
        }

        // Cari pengguna berdasarkan username atau NIP pegawai
        $pengguna = \App\Models\Pengguna::where('username', $login)
            ->orWhereHas('pegawai', function($q) use ($login) {
                $q->where('nip', $login);
            })->first();

        if ($pengguna && $pengguna->status_aktif && \Illuminate\Support\Facades\Hash::check($password, $pengguna->password)) {
            RateLimiter::clear($throttleKey);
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

        RateLimiter::hit($throttleKey, 60);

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
