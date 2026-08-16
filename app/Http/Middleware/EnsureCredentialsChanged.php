<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Paksa pengguna ganti username+password sebelum bisa akses rute ber-auth
 * manapun selama `pengguna.wajib_ganti_kredensial=true` (keputusan user
 * 2026-08-07: akun baru default username & password = NIP, wajib diganti
 * saat login pertama). Route ganti-kredensial itu sendiri & logout
 * dikecualikan supaya tidak infinite-redirect.
 */
class EnsureCredentialsChanged
{
    private const RUTE_DIKECUALIKAN = ['ganti-kredensial.index', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->wajib_ganti_kredensial) {
            return $next($request);
        }

        if (in_array($request->route()?->getName(), self::RUTE_DIKECUALIKAN, true)) {
            return $next($request);
        }

        return redirect()->route('ganti-kredensial.index');
    }
}
