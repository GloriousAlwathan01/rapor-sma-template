<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sebelum terpasang semua halaman menuju /pasang. Sesudahnya /pasang tertutup selamanya. */
class PastikanTerpasang
{
    public function handle(Request $request, Closure $next): Response
    {
        $terpasang = is_file(config('rapor.penanda'));
        $diPasang = $request->is('pasang');
        abort_if($terpasang && $diPasang, 404);

        return $terpasang || $diPasang || $request->is('up') ? $next($request) : redirect('/pasang');
    }
}
