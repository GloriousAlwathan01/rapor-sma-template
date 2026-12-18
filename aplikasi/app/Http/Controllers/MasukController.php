<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Rapor\Catat;
use App\Rapor\Sandi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class MasukController extends Controller
{
    public function masuk(Request $request): RedirectResponse
    {
        $v = $request->validate(['nama_pengguna' => ['required', 'string', 'max:100'], 'sandi' => ['required', 'string', 'max:200']], Sandi::PESAN);
        $nama = mb_strtolower(trim($v['nama_pengguna']));
        /* satu sekolah sering memakai satu alamat internet, jadi batas per alamat dibuat longgar */
        $batas = [['masuk:'.sha1($nama.'|'.$request->ip()), 5, 300], ['masuk-nama:'.sha1($nama), 30, 900], ['masuk-ip:'.$request->ip(), 200, 600]];
        foreach ($batas as [$kunci, $maks]) {
            if (RateLimiter::tooManyAttempts($kunci, $maks)) {
                throw ValidationException::withMessages(['nama_pengguna' => 'Terlalu banyak percobaan. Coba lagi dalam '.max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60)).' menit.']);
            }
        }
        $p = Pengguna::where('nama_pengguna', $nama)->first();
        if (! $p) {
            $nip = Pengguna::where('nip', trim($v['nama_pengguna']))->limit(2)->get();
            $p = $nip->count() === 1 ? $nip->first() : null;
        }
        /* tetap menghitung walau akunnya tidak ada, supaya lamanya tidak membocorkan nama yang terdaftar */
        static $palsu;
        $cocok = Hash::check($v['sandi'], $p->kata_sandi ?? $palsu ??= Hash::make('tidak-ada'));
        if (! $p || ! $cocok) {
            foreach ($batas as [$kunci, , $detik]) {
                RateLimiter::hit($kunci, $detik);
            }
            if ($p && RateLimiter::attempts($batas[0][0]) === 5) {
                Catat::tulis('Salah kata sandi 5 kali, percobaan dihentikan sementara', $p, oleh: $p);
            }
            throw ValidationException::withMessages(['nama_pengguna' => 'Nama pengguna atau kata sandi belum cocok.']);
        }
        if (! $p->aktif) {
            throw ValidationException::withMessages(['nama_pengguna' => 'Akun ini dinonaktifkan. Hubungi admin sekolah.']);
        }
        RateLimiter::clear($batas[0][0]);
        Auth::login($p);
        $request->session()->regenerate();
        $p->forceFill(['terakhir_masuk' => now()])->save();
        Catat::tulis('Masuk', $p);

        return redirect()->intended('/');
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/masuk');
    }

    public function gantiSandi(Request $request): RedirectResponse
    {
        $p = $request->user();
        $awal = $p->wajib_ganti_sandi;
        $v = $request->validate(($awal ? [] : ['lama' => ['required', 'string', 'max:200']]) + ['sandi' => Sandi::aturan($p->nama_pengguna)], Sandi::PESAN);
        if (! $awal && ! Hash::check($v['lama'], $p->kata_sandi)) {
            throw ValidationException::withMessages(['lama' => 'Kata sandi lama belum cocok.']);
        }
        if (Hash::check($v['sandi'], $p->kata_sandi)) {
            throw ValidationException::withMessages(['sandi' => 'Pakai kata sandi yang berbeda dari sebelumnya.']);
        }
        $p->forceFill(['kata_sandi' => $v['sandi'], 'wajib_ganti_sandi' => false])->save();
        $request->session()->regenerate();
        Catat::tulis('Mengganti kata sandinya', $p);

        return redirect($awal ? '/' : '/profil')->with('pesan', 'Kata sandi diganti. Perangkat lain yang masih masuk otomatis keluar.');
    }

    /** Bila admin lupa sandi: pemilik server menaruh kode buatannya di satu file, lalu mengetiknya di sini. */
    public function pulihkan(Request $request): RedirectResponse
    {
        $kode = self::kodePulih();
        abort_if($kode === '', 404);
        $v = $request->validate(['kode' => ['required', 'string'], 'nama_pengguna' => ['required', 'string', 'max:100'], 'sandi' => Sandi::aturan((string) $request->input('nama_pengguna'))], Sandi::PESAN);
        $p = Pengguna::where('nama_pengguna', mb_strtolower(trim($v['nama_pengguna'])))->where('admin', true)->first();
        if (! hash_equals($kode, trim($v['kode'])) || ! $p) {
            throw ValidationException::withMessages(['kode' => 'Kode atau nama pengguna admin belum cocok.']);
        }
        if (! @unlink(config('rapor.pulihkan'))) {
            throw ValidationException::withMessages(['kode' => 'File kode tidak bisa dihapus. Periksa izin folder storage/app.']);
        }
        $p->aktif = true;
        $p->forceFill(['kata_sandi' => $v['sandi'], 'wajib_ganti_sandi' => false])->save();
        Catat::tulis('Kata sandi admin dipulihkan lewat file di server', $p, oleh: $p);

        return redirect('/masuk')->with('pesan', 'Kata sandi baru tersimpan. Silakan masuk.');
    }

    public static function kodePulih(): string
    {
        $f = config('rapor.pulihkan');
        $k = is_file($f) ? trim((string) file_get_contents($f)) : '';

        return strlen($k) >= 12 ? $k : '';
    }
}
