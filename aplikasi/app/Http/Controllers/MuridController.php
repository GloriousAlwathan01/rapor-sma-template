<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Murid;
use App\Rapor\Acuan;
use App\Rapor\Catat;
use App\Rapor\Foto;
use App\Rapor\PindahKelas;
use App\Rapor\Sandi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Data murid. Hanya admin. */
class MuridController extends Controller
{
    public function daftar(Request $request): View
    {
        [$tahun, $daftar] = SusunController::tahun($request);
        $kelas = Kelas::urut(Kelas::where('tahun_ajaran', $tahun)->get());
        $pilih = $request->query('kelas');
        $cari = trim((string) $request->query('cari'));
        $aktif = fn ($q) => $q->pada(2)->whereIn('kelas_id', $kelas->pluck('id'));
        $q = Murid::orderBy('nama')->with(['anggota' => fn ($q) => $q->pada(2)->whereIn('kelas_id', $kelas->pluck('id'))->with('kelas')]);
        if ($cari !== '') {
            $c = addcslashes($cari, '%_\\').'%';
            $q->where(fn ($q) => $q->where('nama', 'like', "%$c")->orWhere('nisn', 'like', $c)->orWhere('nis', 'like', $c));
        } elseif ($pilih === 'tanpa') {
            $q->whereDoesntHave('anggota', $aktif);
        } elseif ($k = $kelas->firstWhere('id', (int) $pilih)) {
            $q->whereHas('anggota', fn ($q) => $q->pada(2)->where('kelas_id', $k->id));
        } else {
            $q->whereHas('anggota', $aktif);
        }

        return view('murid.daftar', ['tahun' => $tahun, 'daftarTahun' => $daftar, 'kelas' => $kelas, 'pilih' => $pilih, 'cari' => $cari, 'murid' => $q->paginate(50)->withQueryString()]);
    }

    public function form(Request $request, ?Murid $murid = null): View
    {
        [$tahun] = SusunController::tahun($request);

        return view('murid.form', ['m' => $murid ?? new Murid, 'agama' => Acuan::ambil('agama'), 'kelas' => Kelas::urut(Kelas::where('tahun_ajaran', $tahun)->get()), 'kelasAwal' => (int) $request->query('kelas'),
            'riwayat' => $murid ? $murid->anggota()->with('kelas.status')->get()->sortByDesc(fn ($a) => $a->kelas->tahun_ajaran.$a->dari_semester) : collect()]);
    }

    public function simpan(Request $request, ?Murid $murid = null): RedirectResponse
    {
        $baru = ! $murid;
        $aturan = [];
        foreach (array_keys(Murid::IDENTITAS) as $k) {
            $aturan[$k] = ['nullable', 'string', 'max:'.Murid::panjang($k)];
        }
        foreach (Murid::TANGGAL as $k) {
            $aturan[$k] = ['nullable', 'date_format:Y-m-d', 'after:1950-01-01', 'before:tomorrow'];
        }
        $v = $request->validate(['nama' => ['required', 'string', 'max:255'], 'nisn' => ['nullable', 'digits:10', Rule::unique('murid')->ignore($murid?->id)], 'jenis_kelamin' => ['nullable', 'in:L,P'], 'agama' => ['nullable', Rule::in(Acuan::ambil('agama'))], 'foto' => ['nullable', 'file', 'max:8192']]
            + ($baru ? ['kelas_id' => ['required', 'exists:kelas,id']] : []) + $aturan,
            ['nisn.digits' => 'NISN terdiri dari 10 angka.', 'nisn.unique' => 'NISN ini sudah dipakai murid lain.', 'date_format' => 'Tanggal tidak valid.', 'before' => 'Tanggal tidak valid.', 'after' => 'Tanggal tidak valid.', 'kelas_id.*' => 'Pilih kelasnya.'] + Sandi::PESAN);
        $m = $murid ?? new Murid;
        foreach (array_keys(Murid::IDENTITAS) as $k) {
            $isi = trim((string) ($v[$k] ?? ''));
            $m->$k = $isi === '' && in_array($k, ['nisn', ...Murid::TANGGAL], true) ? null : $isi;
        }
        if ($request->hasFile('foto')) {
            $m->foto = Foto::bacaUnggahan($request->file('foto'), 240, 320);
        } elseif ($request->boolean('hapus_foto')) {
            $m->foto = null;
        }
        DB::transaction(function () use ($m, $baru, $v) {
            if ($baru) {
                $k = Kelas::findOrFail($v['kelas_id']);
                if (! $k->draf(2)) {
                    throw ValidationException::withMessages(['kelas_id' => "Rapor kelas $k->nama sudah diajukan atau dikunci."]);
                }
                $m->save();
                AnggotaKelas::create(['kelas_id' => $k->id, 'murid_id' => $m->id, 'dari_semester' => $k->draf(1) ? 1 : 2, 'sampai_semester' => 2]);
                Catat::tulis("Menambah murid $m->nama ke $k->nama", $m);
            } else {
                Catat::simpan($m, "Mengubah data murid $m->nama");
            }
        });

        return redirect("/murid/$m->id")->with('pesan', "Data $m->nama disimpan.");
    }

    public function pindah(Request $request, Murid $murid, AnggotaKelas $anggota): RedirectResponse
    {
        $v = $request->validate(['ke' => ['required'], 'mulai' => ['required', 'in:1,2']], ['required' => 'Pilih kelas tujuan dan semesternya.']);
        try {
            if ($v['ke'] === 'keluar') {
                PindahKelas::keluarkan($anggota, (int) $v['mulai']);
                $p = "$murid->nama tidak lagi terdaftar mulai semester {$v['mulai']}. Datanya tetap tersimpan.";
            } else {
                $ke = Kelas::findOrFail($v['ke']);
                $n = PindahKelas::jalankan($anggota, $ke, (int) $v['mulai']);
                $p = "$murid->nama pindah ke $ke->nama mulai semester {$v['mulai']}.".($n ? " $n nilai TP tidak ikut karena daftar TP di $ke->nama berbeda. Nilai akhirnya tetap." : '');
            }
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['ke' => $e->getMessage()]);
        }

        return redirect("/murid/$murid->id")->with('pesan', $p);
    }

    public function hapus(Murid $murid): RedirectResponse
    {
        if ($murid->punyaRiwayat()) {
            throw ValidationException::withMessages(['murid' => "$murid->nama sudah punya nilai atau catatan, jadi tidak bisa dihapus. Pakai pilihan keluar sekolah."]);
        }
        $murid->delete();
        Catat::tulis("Menghapus murid $murid->nama", $murid);

        return redirect('/murid')->with('pesan', "$murid->nama dihapus.");
    }

    /** Dipanggil satu per satu dari browser, supaya tidak terhalang batas unggahan hosting. */
    public function fotoMassal(Request $request, Kelas $kelas): JsonResponse
    {
        $request->validate(['nama' => ['required', 'string', 'max:255'], 'foto' => ['required', 'file', 'max:8192']]);
        $rapat = fn ($x) => preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $x));
        $a = $rapat(pathinfo($request->input('nama'), PATHINFO_FILENAME));
        $murid = $kelas->anggotaPada(2)->with('murid')->get()->pluck('murid');
        $cocok = $murid->filter(fn ($m) => $a !== '' && in_array($a, [$rapat($m->nisn), $rapat($m->nis), $rapat($m->nama)], true));
        if ($cocok->isEmpty()) {
            $cocok = $murid->filter(fn ($m) => ($m->nisn && str_contains($a, $m->nisn)) || (strlen($rapat($m->nama)) > 4 && str_contains($a, $rapat($m->nama))));
        }
        if ($cocok->count() !== 1) {
            return response()->json(['galat' => $cocok->isEmpty() ? 'tidak cocok dengan murid mana pun' : 'cocok dengan lebih dari satu murid'], 422);
        }
        $m = $cocok->first();
        $m->foto = Foto::bacaUnggahan($request->file('foto'), 240, 320);
        Catat::simpan($m, "Memasang foto $m->nama");

        return response()->json(['murid' => $m->nama]);
    }
}
