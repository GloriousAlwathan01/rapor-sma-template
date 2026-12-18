<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Sekolah;
use App\Rapor\Cetakan;
use App\Rapor\Lembar;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Rapor, pelengkap, dan leger. Berkasnya dibuat di browser dari isi yang dikirim data(). */
class CetakController extends Controller
{
    public function halaman(Request $request, Kelas $kelas): View
    {
        Gate::authorize('cetak', $kelas);
        $s = KelasController::semester($request);
        $kelas->load('status');
        $lembar = $kelas->statusSemester($s) === 'dikunci' ? collect() : Lembar::kelas($kelas, $s);

        return view('cetak', ['kelas' => $kelas, 'semester' => $s, 'murid' => $kelas->anggotaPada($s)->with('murid:id,nama')->get()->sortBy(fn ($a) => mb_strtolower($a->murid->nama)),
            'kurang' => $lembar->filter(fn ($l) => $l->kurang())->map(fn ($l) => $l->anggota->murid->nama)->values(),
            'kurangData' => $kelas->anggotaPada($s)->whereHas('murid', fn ($q) => $q->where(fn ($q) => $q->whereNull('tanggal_lahir')->orWhere('ayah', '')->orWhereNull('nisn')))->with('murid:id,nama')->get()->pluck('murid.nama'),
            'kertas' => Sekolah::first()?->aturanNilai()->lain['kertas'] ?? 'a4', 'pilih' => (int) $request->query('murid'), 'dok' => $request->query('dok', 'rapor')]);
    }

    public function data(Request $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('cetak', $kelas);

        return response()->json(Cetakan::untuk($kelas, KelasController::semester($request)), 200, ['Cache-Control' => 'no-store']);
    }

    public function leger(Request $request, Kelas $kelas): View
    {
        Gate::authorize('cetak', $kelas);
        $s = KelasController::semester($request);
        $kelas->load('status');
        $p = Cetakan::untuk($kelas, $s);

        return view('leger', ['kelas' => $kelas, 'semester' => $s, 'leger' => $p['leger'], 'beku' => $p['beku']]);
    }
}
