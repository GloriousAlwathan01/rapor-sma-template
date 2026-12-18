<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\StatusRapor;
use App\Rapor\Catat;
use App\Rapor\Cetakan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Alur rapor: wali kelas mengajukan, admin mengunci atau mengembalikan, dan hanya admin yang membuka kunci dengan alasan. */
class StatusController extends Controller
{
    public function ajukan(Request $request, Kelas $kelas): RedirectResponse
    {
        return $this->ubah($request, $kelas, 'ajukan', function (StatusRapor $st, int $s) use ($kelas, $request) {
            abort_unless($kelas->anggotaPada($s)->exists(), 422, 'Kelas ini belum punya murid.');
            $st->fill(['status' => 'diajukan', 'alasan_kembali' => '', 'diajukan_oleh' => $request->user()->id, 'diajukan_pada' => now()])->save();

            return ["Mengajukan rapor kelas $kelas->nama semester $s", 'Rapor diajukan ke admin. Isian tidak bisa diubah sampai dikembalikan.'];
        });
    }

    public function batal(Request $request, Kelas $kelas): RedirectResponse
    {
        return $this->ubah($request, $kelas, 'batalAjukan', function (StatusRapor $st, int $s) use ($kelas) {
            $st->fill(['status' => 'draf'])->save();

            return ["Membatalkan pengajuan rapor kelas $kelas->nama semester $s", 'Pengajuan dibatalkan. Isian bisa diubah lagi.'];
        });
    }

    public function kunci(Request $request, Kelas $kelas): RedirectResponse
    {
        return $this->ubah($request, $kelas, 'periksa', function (StatusRapor $st, int $s) use ($kelas, $request) {
            $st->fill(['status' => 'dikunci', 'dikunci_oleh' => $request->user()->id, 'dikunci_pada' => now()])->save();
            Cetakan::bekukan($st);

            return ["Mengunci rapor kelas $kelas->nama semester $s", 'Rapor dikunci dan siap dicetak tanpa tanda draf.'];
        });
    }

    public function kembalikan(Request $request, Kelas $kelas): RedirectResponse
    {
        $alasan = $this->alasan($request);

        return $this->ubah($request, $kelas, 'periksa', function (StatusRapor $st, int $s) use ($kelas, $alasan) {
            $st->fill(['status' => 'draf', 'alasan_kembali' => $alasan])->save();

            return ["Mengembalikan rapor kelas $kelas->nama semester $s ke wali kelas. Alasan: $alasan", 'Rapor dikembalikan ke wali kelas.'];
        });
    }

    public function bukaKunci(Request $request, Kelas $kelas): RedirectResponse
    {
        $alasan = $this->alasan($request);

        return $this->ubah($request, $kelas, 'bukaKunci', function (StatusRapor $st, int $s) use ($kelas, $alasan) {
            $st->cetakan()->delete();
            $st->fill(['status' => 'draf', 'alasan_kembali' => $alasan, 'dikunci_oleh' => null, 'dikunci_pada' => null])->save();

            return ["Membuka kunci rapor kelas $kelas->nama semester $s. Alasan: $alasan", 'Kunci dibuka. Wali kelas bisa mengubah isian lagi, lalu mengajukan ulang.'];
        });
    }

    private function alasan(Request $request): string
    {
        return trim($request->validate(['alasan' => 'required|string|max:500'], ['alasan.required' => 'Tulis alasannya, supaya wali kelas tahu apa yang perlu diperbaiki.'])['alasan']);
    }

    private function ubah(Request $request, Kelas $kelas, string $hak, callable $f): RedirectResponse
    {
        $s = (int) $request->validate(['semester' => 'required|in:1,2'])['semester'];
        [$catat, $pesan] = DB::transaction(function () use ($kelas, $s, $hak, $f) {
            $st = StatusRapor::lockForUpdate()->firstOrCreate(['kelas_id' => $kelas->id, 'semester' => $s]);
            $kelas->setRelation('status', $kelas->status()->get());
            Gate::authorize($hak, [$kelas, $s]);
            [$catat, $pesan] = $f($st, $s);
            Catat::tulis($catat, $kelas);

            return [$catat, $pesan];
        });

        return redirect("/kelas/$kelas->id?semester=$s")->with('pesan', $pesan);
    }
}
