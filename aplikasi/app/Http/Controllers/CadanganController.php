<?php

namespace App\Http\Controllers;

use App\Rapor\Cadangan;
use App\Rapor\Catat;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Cadangan seluruh data: dibuat otomatis setiap hari, bisa diunduh ke flashdisk, dan dipulihkan di komputer atau hosting lain. */
class CadanganController extends Controller
{
    public function daftar(): View
    {
        return view('cadangan', ['daftar' => Cadangan::daftar()]);
    }

    public function buat(): RedirectResponse
    {
        @set_time_limit(600);
        $f = Cadangan::buat();
        Catat::tulis('Membuat cadangan '.basename($f));

        return redirect('/cadangan')->with('pesan', 'Cadangan dibuat. Unduh untuk disimpan di flashdisk.');
    }

    public function unduh(string $nama): BinaryFileResponse
    {
        abort_unless(in_array($nama, array_column(Cadangan::daftar(), 'nama'), true), 404);
        Catat::tulis("Mengunduh cadangan $nama");

        return response()->download(config('rapor.cadangan').DIRECTORY_SEPARATOR.$nama);
    }

    public function pulihkan(Request $request): RedirectResponse
    {
        $request->validate(['file' => 'required|file|max:512000', 'yakin' => 'required|in:GANTI SEMUA DATA'],
            ['yakin.*' => 'Ketik GANTI SEMUA DATA dengan huruf besar untuk memastikan.', 'file.required' => 'Pilih berkas cadangan.']);
        @set_time_limit(1200);
        $p = $request->user();
        try {
            Cadangan::kepala($request->file('file')->getRealPath());
            $sebelum = Cadangan::buat('sebelum dipulihkan');
            $n = Cadangan::pulihkan($request->file('file')->getRealPath());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
        Catat::tulis("Memulihkan seluruh data dari cadangan {$request->file('file')->getClientOriginalName()}. Isi sebelumnya disimpan sebagai ".basename($sebelum), oleh: $p);
        Auth::logout();
        $request->session()->invalidate();

        return redirect('/masuk')->with('pesan', array_sum($n).' baris data dipulihkan. Masuk dengan akun yang ada di cadangan itu.');
    }
}
