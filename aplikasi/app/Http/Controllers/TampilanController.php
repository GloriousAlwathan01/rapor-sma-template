<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use App\Rapor\Catat;
use App\Rapor\Foto;
use App\Rapor\Tema;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Warna tiap peran dan halaman masuk. Terlihat sebelum login, jadi jangan berisi data murid. */
class TampilanController extends Controller
{
    public function form(): View
    {
        return view('tampilan', ['t' => Tema::rapikan(Sekolah::firstOrFail()->tampilan)]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $v = $request->validate(['warna' => 'required|array', 'warna.*' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'foto' => 'nullable|file|max:12288',
            'posisi' => ['required', Rule::in(['center', 'top', 'bottom', 'left', 'right'])], 'judul' => 'nullable|string|max:60', 'kalimat' => 'nullable|string|max:120'],
            ['warna.*.regex' => 'Pilih warna dari daftar atau pemilih warna.']);
        $s = Sekolah::firstOrFail();
        $lama = Tema::rapikan($s->tampilan);
        $foto = $request->hasFile('foto') ? Foto::lebar($request->file('foto')) : ($request->boolean('hapus_foto') ? null : $lama['foto']);
        $s->tampilan = Tema::rapikan(['warna' => $v['warna'], 'foto' => $foto] + $v);
        Catat::simpan($s, 'Mengubah tampilan');

        return redirect('/tampilan')->with('pesan', 'Tampilan disimpan.');
    }
}
