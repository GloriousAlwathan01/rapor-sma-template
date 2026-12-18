<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Diperiksa di setiap halaman: akun nonaktif langsung keluar, dan sandi awal wajib diganti dulu. */
class AkunSiap
{
    public function handle(Request $request, Closure $next): Response
    {
        $p = $request->user();
        if ($request->expectsJson() && (! $p->aktif || $p->wajib_ganti_sandi)) {
            abort(401);
        }
        if (! $p->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/masuk')->withErrors(['nama_pengguna' => 'Akun ini dinonaktifkan. Hubungi admin sekolah.']);
        }

        return $p->wajib_ganti_sandi && ! $request->is('ganti-sandi', 'keluar') ? redirect('/ganti-sandi') : $next($request);
    }
}
