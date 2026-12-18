<?php

use App\Http\Middleware\PastikanTerpasang;
use App\Http\Middleware\TajukAman;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

require_once __DIR__.'/siapkan.php';

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [PastikanTerpasang::class], append: [TajukAman::class]);
        $middleware->authenticateSessions();
        /* Di belakang tunnel atau proksi HTTPS, misalnya Cloudflare Tunnel. Diisi lewat variabel lingkungan sistem, bukan .env.
           Hanya jenis sambungan yang dipercaya, bukan alamat IP, supaya batas percobaan masuk tidak bisa dikelabui. */
        if ($p = getenv('PROKSI_TEPERCAYA')) {
            $middleware->trustProxies(at: $p === '*' ? '*' : array_map('trim', explode(',', $p)), headers: Request::HEADER_X_FORWARDED_PROTO);
        }
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419 && ! $request->expectsJson()) {
                return redirect($request->user() ? url()->previous('/') : '/masuk')->withErrors(['nama_pengguna' => 'Halaman terlalu lama terbuka. Silakan ulangi.']);
            }
        });
        $exceptions->render(function (\App\Rapor\RaporDikunci $e, Request $request) {
            return $request->expectsJson() ? response()->json(['message' => $e->getMessage()], 409) : back()->withInput()->withErrors(['kunci' => $e->getMessage()]);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

if ($data = rapor_folder_data()) {
    $app->useEnvironmentPath($data);
    $app->useStoragePath($data.DIRECTORY_SEPARATOR.'storage');
}

return $app;
