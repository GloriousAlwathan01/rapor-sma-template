<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KirimanNilai;
use App\Models\Mapel;
use App\Models\StatusRapor;
use App\Models\Ujian;
use App\Rapor\Catat;
use App\Rapor\Excel\Baca;
use App\Rapor\Excel\Tulis;
use App\Rapor\KolomNilai;
use App\Rapor\Lembar;
use App\Rapor\SimpanIsian;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class IsianController extends Controller
{
    /** Penyimpanan otomatis dari public/isian.js. Hak akses diperiksa per isian di SimpanIsian. */
    public function simpan(Request $request, Kelas $kelas): JsonResponse
    {
        Gate::authorize('lihat', $kelas);
        $v = $request->validate(['semester' => ['required', 'in:1,2'], 'ubah' => ['required', 'array', 'list', 'max:200'], 'ubah.*.a' => ['required', 'integer'], 'ubah.*.m' => ['nullable', 'integer'], 'ubah.*.k' => ['required', 'string', 'max:40'], 'ubah.*.id' => ['nullable', 'string', 'max:120']]);
        $isi = collect($v['ubah'])->map(fn ($x, $i) => ['a' => (int) $x['a'], 'm' => isset($x['m']) ? (int) $x['m'] : null] + $x + ['v' => $request->json("ubah.$i.v", $request->input("ubah.$i.v")), 'd' => $request->json("ubah.$i.d", $request->input("ubah.$i.d"))])->all();

        return response()->json(SimpanIsian::jalankan($request->user(), $kelas, (int) $v['semester'], $isi));
    }

    public function kirim(Request $request, Kelas $kelas, Mapel $mapel): RedirectResponse
    {
        $s = (int) $request->validate(['semester' => ['required', 'in:1,2']])['semester'];
        DB::transaction(function () use ($request, $kelas, $mapel, $s) {
            StatusRapor::where(['kelas_id' => $kelas->id, 'semester' => $s])->lockForUpdate()->first();
            Gate::authorize('isi', [$mapel, $s]);
            $l = Lembar::kelas($kelas, $s)->filter(fn ($l) => $l->mapel->contains('id', $mapel->id));
            if (! $l->contains(fn ($x) => $x->nilai->get($mapel->id)?->akhir !== null)) {
                throw ValidationException::withMessages(['kirim' => 'Belum ada nilai yang bisa dikirim.']);
            }
            KirimanNilai::create(['mapel_id' => $mapel->id, 'semester' => $s, 'oleh' => $request->user()->id, 'dikirim_pada' => now()]);
            Catat::tulis("Mengirim nilai $mapel->nama $kelas->nama semester $s", $mapel);
        });

        return back()->with('pesan', 'Nilai terkirim ke wali kelas dan tidak bisa diubah sampai ditarik kembali.');
    }

    public function tarik(Request $request, Kelas $kelas, Mapel $mapel): RedirectResponse
    {
        $s = (int) $request->validate(['semester' => ['required', 'in:1,2']])['semester'];
        Gate::authorize('bukaKiriman', [$mapel, $s]);
        KirimanNilai::where(['mapel_id' => $mapel->id, 'semester' => $s])->delete();
        Catat::tulis(($mapel->guru_id === $request->user()->id ? 'Menarik kembali' : 'Mengembalikan ke guru')." nilai $mapel->nama $kelas->nama semester $s", $mapel);

        return back()->with('pesan', "Nilai $mapel->nama bisa diubah lagi. Jangan lupa kirim ulang setelah selesai.");
    }

    /** Kehadiran dan ujian sekolah, satu kelas sekaligus. */
    public function kehadiran(Request $request, Kelas $kelas): View
    {
        Gate::authorize('lihatSemua', $kelas);
        $s = KelasController::semester($request);
        $ujian = Ujian::where('pengisi', 'wali')->orderBy('id')->get();

        return view('kehadiran', ['kelas' => $kelas, 'semester' => $s, 'ujian' => $ujian, 'pilih' => $ujian->where('cakupan', 'mapel')->firstWhere('id', (int) $request->query('ujian')), 'lembar' => Lembar::kelas($kelas, $s), 'boleh' => Gate::allows('isiRapor', [$kelas, $s]), 'mapel' => $kelas->mapel()->get()]);
    }

    public function tema(Request $request, Kelas $kelas): RedirectResponse
    {
        $v = $request->validate(['semester' => ['required', 'in:1,2'], 'tema' => ['nullable', 'string', 'max:200']]);
        Gate::authorize('isiRapor', [$kelas, (int) $v['semester']]);
        $st = StatusRapor::where(['kelas_id' => $kelas->id, 'semester' => $v['semester']])->firstOrFail()->fill(['tema_kokurikuler' => trim($v['tema'] ?? '')]);
        Catat::simpan($st, "Mengubah tema kokurikuler $kelas->nama semester {$v['semester']}");

        return back()->with('pesan', 'Tema kokurikuler disimpan.');
    }

    public function formatExcel(Request $request, Kelas $kelas, Mapel $mapel): Response
    {
        Gate::authorize('lihat', $mapel);
        $s = KelasController::semester($request);
        $g = KolomNilai::kelompok($kelas, $mapel, $s)->firstWhere('kunci', (string) $request->query('agama')) ?? abort(404);
        $kolom = [['ID (jangan diubah)', 10], ['NISN', 14], ['Nama murid', 30], ...array_map(fn ($k) => [$k['excel'], $k['k'] === 'akhir' || $k['k'] === 'keterampilan' ? 22 : 13], $g['kolom'])];
        $baris = $g['lembar']->map(fn ($l) => [$l->anggota->id, $l->anggota->murid->nisn, $l->anggota->murid->nama, ...array_map(fn ($k) => $k['hasil'] && $l->hasilRincian($mapel)[$k['k']] !== null ? '' : KolomNilai::tulis(KolomNilai::ambil($l, $mapel, $k['k'])), $g['kolom'])]);
        $nama = preg_replace('/[^\pL\pN._ -]/u', '-', "Nilai $mapel->nama $kelas->nama Semester $s".($g['kunci'] ? " {$g['kunci']}" : '')).'.xlsx';

        return response(Tulis::lembar('Nilai', "$mapel->nama, kelas $kelas->nama, semester $s. Isi angka 0 sampai 100. Sel yang dikosongkan tidak mengubah nilai yang sudah ada.", $kolom, $baris), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => "attachment; filename=\"nilai.xlsx\"; filename*=UTF-8''".rawurlencode($nama)]);
    }

    public function imporExcel(Request $request, Kelas $kelas, Mapel $mapel): RedirectResponse
    {
        $s = (int) $request->validate(['semester' => ['required', 'in:1,2'], 'file' => ['required', 'file', 'max:8192']], ['file.*' => 'Pilih file Excel hasil unduhan, paling besar 8 MB.'])['semester'];
        Gate::authorize('isi', [$mapel, $s]);
        try {
            $baris = collect(Baca::berkas($request->file('file')->getRealPath()))->first(fn ($x, $n) => $n === 'Nilai');
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
        if (! $baris || ! str_starts_with((string) ($baris[3][1] ?? ''), 'ID')) {
            throw ValidationException::withMessages(['file' => 'File tidak dikenali. Pakai file dari tombol Unduh format Excel.']);
        }
        $kelompok = KolomNilai::kelompok($kelas, $mapel, $s);
        /* judul kolom memuat kalimat TP, jadi file lama tidak bisa masuk ke TP yang sudah berganti */
        $judul = $kelompok->flatMap(fn ($g) => array_column($g['kolom'], 'k', 'excel'));
        $kolom = [];
        foreach ($baris[3] as $c => $j) {
            if ($c > 3) {
                $kolom[$c] = $judul[$j] ?? throw ValidationException::withMessages(['file' => "Kolom \"$j\" tidak cocok dengan daftar kolom sekarang. Unduh format yang baru, lalu salin nilainya."]);
            }
        }
        $lembar = Lembar::kelas($kelas, $s);
        $perNisn = $lembar->filter(fn ($l) => $l->anggota->murid->nisn)->keyBy(fn ($l) => $l->anggota->murid->nisn);
        $ubah = $galat = [];
        foreach ($baris as $r => $x) {
            if ($r < 4 || (! isset($x[1]) && ! isset($x[2]) && ! isset($x[3]))) {
                continue;
            }
            $nisn = str_pad((string) ($x[2] ?? ''), 10, '0', STR_PAD_LEFT);
            $l = isset($x[2]) && isset($perNisn[$nisn]) ? $perNisn[$nisn] : $lembar->get((int) ($x[1] ?? 0));
            if (! $l) {
                $galat[] = "Baris $r: murid tidak ditemukan di kelas ini";

                continue;
            }
            foreach ($kolom as $c => $k) {
                if (isset($x[$c])) {
                    $ubah[] = ['id' => "Baris $r: ".$l->anggota->murid->nama, 'a' => $l->anggota->id, 'm' => $mapel->id, 'k' => $k, 'v' => $x[$c]];
                }
            }
        }
        /* rincian dulu, supaya kolom nilai akhir yang ikut terisi ditolak dengan alasan yang benar */
        usort($ubah, fn ($a, $b) => in_array($a['k'], ['akhir', 'keterampilan'], true) <=> in_array($b['k'], ['akhir', 'keterampilan'], true));
        @set_time_limit(120);
        $h = collect(SimpanIsian::jalankan($request->user(), $kelas, $s, $ubah, false)['hasil']);
        $galat = [...$galat, ...$h->where('status', 'tolak')->map(fn ($x) => "{$x['id']}: {$x['galat']}")->unique()->all()];

        return back()->with('pesan', $h->where('status', 'ok')->count().' nilai terbaca dari Excel.')->with('galatImpor', $galat);
    }
}
