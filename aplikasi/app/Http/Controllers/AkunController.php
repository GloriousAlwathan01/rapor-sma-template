<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Rapor\Catat;
use App\Rapor\Sandi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Hanya admin, dijaga di routes/web.php. */
class AkunController extends Controller
{
    public function daftar(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));

        return view('akun.daftar', ['cari' => $cari, 'akun' => Pengguna::orderBy('nama')
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q->where('nama', 'like', '%'.addcslashes($cari, '%_\\').'%')->orWhere('nama_pengguna', 'like', '%'.addcslashes($cari, '%_\\').'%')))
            ->paginate(50)->withQueryString()]);
    }

    public function form(?Pengguna $pengguna = null): View
    {
        return view('akun.form', ['p' => $pengguna ?? new Pengguna]);
    }

    public function buat(Request $request): RedirectResponse
    {
        $p = $this->isi($request, new Pengguna);
        $sandi = Sandi::acak();
        $p->forceFill(['kata_sandi' => $sandi, 'wajib_ganti_sandi' => true]);
        Catat::simpan($p, "Membuat akun $p->nama");

        return redirect('/akun')->with('sandiBaru', ['nama' => $p->nama, 'nama_pengguna' => $p->nama_pengguna, 'sandi' => $sandi]);
    }

    public function ubah(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $this->isi($request, $pengguna);
        if ($pengguna->is($request->user()) && ! $pengguna->admin) {
            throw ValidationException::withMessages(['admin' => 'Anda tidak bisa mencabut hak admin dari akun sendiri.']);
        }
        Catat::simpan($pengguna, "Mengubah akun $pengguna->nama");

        return redirect('/akun')->with('pesan', "Akun $pengguna->nama disimpan.");
    }

    public function aturUlangSandi(Request $request, Pengguna $pengguna): RedirectResponse
    {
        abort_if($pengguna->is($request->user()), 403, 'Ganti kata sandi sendiri lewat Profil saya.');
        $sandi = Sandi::acak();
        $pengguna->forceFill(['kata_sandi' => $sandi, 'wajib_ganti_sandi' => true])->save();
        Catat::tulis("Mengatur ulang kata sandi $pengguna->nama", $pengguna);

        return redirect('/akun')->with('sandiBaru', ['nama' => $pengguna->nama, 'nama_pengguna' => $pengguna->nama_pengguna, 'sandi' => $sandi]);
    }

    public function aktif(Request $request, Pengguna $pengguna): RedirectResponse
    {
        abort_if($pengguna->is($request->user()), 403, 'Anda tidak bisa menonaktifkan akun sendiri.');
        $pengguna->aktif = $request->boolean('aktif');
        Catat::simpan($pengguna, ($pengguna->aktif ? 'Mengaktifkan' : 'Menonaktifkan')." akun $pengguna->nama");

        return redirect('/akun')->with('pesan', "Akun $pengguna->nama ".($pengguna->aktif ? 'aktif lagi.' : 'dinonaktifkan dan langsung keluar.'));
    }

    private function isi(Request $request, Pengguna $p): Pengguna
    {
        $request->merge(['nama_pengguna' => mb_strtolower(trim((string) $request->input('nama_pengguna')))]);
        $v = $request->validate([
            'nama' => ['required', 'string', 'max:200'], 'nip' => ['nullable', 'string', 'max:30'],
            'nama_pengguna' => ['required', 'regex:/^[a-z0-9._\-]{3,60}$/', Rule::unique('pengguna')->ignore($p->id)],
        ], ['nama_pengguna.regex' => 'Pakai 3 sampai 60 huruf kecil, angka, titik, atau tanda hubung, tanpa spasi.', 'nama_pengguna.unique' => 'Nama pengguna ini sudah dipakai.'] + Sandi::PESAN);
        $p->fill(['nama' => $v['nama'], 'nip' => $v['nip'] ?? null, 'nama_pengguna' => $v['nama_pengguna']]);
        $p->admin = $request->boolean('admin');
        $p->pemantau = $request->boolean('pemantau');

        return $p;
    }
}
