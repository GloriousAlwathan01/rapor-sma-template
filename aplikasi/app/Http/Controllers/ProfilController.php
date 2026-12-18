<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Rapor\Catat;
use App\Rapor\Foto;
use App\Rapor\Sandi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProfilController extends Controller
{
    public function simpan(Request $request): RedirectResponse
    {
        $v = $request->validate(['nama' => ['required', 'string', 'max:200'], 'nip' => ['nullable', 'string', 'max:30'], 'foto' => ['nullable', 'file', 'max:8192']],
            ['foto.max' => 'Foto maksimal 8 MB.', 'foto.uploaded' => 'Foto gagal diunggah. Coba foto yang lebih kecil.'] + Sandi::PESAN);
        $p = $request->user();
        $p->fill(['nama' => $v['nama'], 'nip' => $v['nip'] ?? null]);
        if ($request->hasFile('foto')) {
            $p->foto = Foto::bacaUnggahan($request->file('foto'));
        } elseif ($request->boolean('hapus_foto')) {
            $p->foto = null;
        }
        Catat::simpan($p, 'Memperbarui profilnya');

        return back()->with('pesan', 'Profil disimpan.');
    }

    public function foto(Pengguna $pengguna): Response
    {
        $d = Foto::aman($pengguna->foto);
        abort_unless($d, 404);
        [$jenis, $isi] = explode(';base64,', substr($d, 5), 2);

        return response(base64_decode($isi), 200, ['Content-Type' => $jenis]);
    }
}
