<?php

namespace App\Http\Controllers;

use App\Models\KepalaSekolah;
use App\Models\NilaiUjian;
use App\Models\Sekolah;
use App\Models\Ujian;
use App\Rapor\Catat;
use App\Rapor\Foto;
use App\Rapor\HitungUlang;
use App\Rapor\Sandi;
use App\Rapor\SusunKelas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SekolahController extends Controller
{
    public const IDENTITAS = ['nama' => 'Nama sekolah', 'npsn' => 'NPSN', 'alamat' => 'Alamat', 'desa' => 'Kelurahan/desa', 'kecamatan' => 'Kecamatan', 'kota' => 'Kabupaten/kota', 'provinsi' => 'Provinsi', 'kode_pos' => 'Kode pos', 'telepon' => 'Telepon', 'situs' => 'Situs web', 'email' => 'Email', 'kementerian' => 'Nama kementerian di sampul'];

    public const JENIS = ['merdeka' => ['tp' => 'Rata-rata tujuan pembelajaran', 'sts' => 'PTS atau STS', 'sas' => 'PAS atau SAS'], 'pengetahuan' => ['ph' => 'Rata-rata penilaian harian', 'pts' => 'PTS', 'pas' => 'PAS']];

    public function form(): View
    {
        $s = Sekolah::firstOrFail();

        return view('sekolah', ['s' => $s, 'a' => $s->aturanNilai(), 'kepala' => KepalaSekolah::orderByDesc('mulai')->get(), 'ujian' => Ujian::orderBy('id')->get()]);
    }

    public function identitas(Request $request): RedirectResponse
    {
        $v = $request->validate(['nama' => ['required', 'string', 'max:255'], 'logo' => ['nullable', 'file', 'max:8192'], 'kurikulum' => ['required', Rule::in(array_keys(SusunKelas::KURIKULUM))]]
            + array_fill_keys(array_keys(array_slice(self::IDENTITAS, 1)), ['nullable', 'string', 'max:255']), Sandi::PESAN);
        unset($v['logo']);
        $s = Sekolah::firstOrFail()->fill(array_map(fn ($x) => (string) $x, $v));
        if ($request->hasFile('logo')) {
            $s->logo = Foto::logo($request->file('logo'));
        } elseif ($request->boolean('hapus_logo')) {
            $s->logo = null;
        }
        Catat::simpan($s, 'Mengubah data sekolah');

        return redirect('/sekolah')->with('pesan', 'Data sekolah disimpan.');
    }

    public function kepala(Request $request): RedirectResponse
    {
        $v = $request->validate(['kepala' => ['array', 'max:30'], 'kepala.*.nama' => ['nullable', 'string', 'max:255'], 'kepala.*.nip' => ['nullable', 'string', 'max:30'], 'kepala.*.mulai' => ['nullable', 'date_format:Y-m-d', 'after:1950-01-01']],
            ['date_format' => 'Tanggal tidak valid.', 'after' => 'Tanggal tidak valid.'] + Sandi::PESAN);
        $baru = collect($v['kepala'] ?? [])->filter(fn ($k) => trim($k['nama'] ?? '') !== '')->map(fn ($k) => ['nama' => trim($k['nama']), 'nip' => trim($k['nip'] ?? ''), 'mulai' => ($k['mulai'] ?? null) ?: null])->values();
        if ($baru->isEmpty()) {
            throw ValidationException::withMessages(['kepala' => 'Isi minimal satu kepala sekolah.']);
        }
        if ($baru->pluck('mulai')->map(fn ($x) => (string) $x)->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['kepala' => 'Dua kepala sekolah tidak bisa mulai di tanggal yang sama. Hanya satu yang tanggalnya boleh kosong.']);
        }
        $lama = KepalaSekolah::orderByDesc('mulai')->get();
        $teks = fn ($l) => collect($l)->map(fn ($k) => $k['nama'].($k['mulai'] ? " sejak {$k['mulai']}" : ''))->implode('; ');
        DB::transaction(function () use ($baru, $lama, $teks) {
            KepalaSekolah::query()->delete();
            $baru->each(fn ($k) => KepalaSekolah::create($k));
            Catat::tulis('Mengubah daftar kepala sekolah', null, ['kepala sekolah' => $teks($lama)], ['kepala sekolah' => $teks($baru->sortByDesc('mulai'))]);
        });

        return redirect('/sekolah#kepala')->with('pesan', 'Kepala sekolah disimpan. Rapor memakai nama yang menjabat pada tanggal rapornya.');
    }

    public function aturan(Request $request): RedirectResponse
    {
        $angka = ['required', 'integer', 'between:0,100'];
        $v = $request->validate(['batas.*' => $angka, 'batas' => ['required', 'array:sb,baik,kktp,intensif', 'size:4'], 'kurtilas' => ['required', 'array:a,bp,b,kkm,cara', 'size:5'], 'kurtilas.a' => $angka, 'kurtilas.bp' => $angka, 'kurtilas.b' => $angka, 'kurtilas.kkm' => $angka, 'kurtilas.cara' => ['required', 'in:rinci,akhir'],
            'bobot' => ['required', 'array'], 'bobot.*.*' => $angka, 'potong' => ['required', 'array:s,i,a', 'size:3'], 'potong.*' => ['required', 'numeric', 'between:0,100'], 'ekstrakurikuler' => ['nullable', 'string', 'max:4000'],
        ], ['required' => 'Bagian ini wajib diisi.', 'integer' => 'Isi dengan angka bulat 0 sampai 100.', 'between' => 'Isi dengan angka 0 sampai 100.', 'numeric' => 'Isi dengan angka.']);
        $n = fn ($g, $k) => (int) $v[$g][$k];
        if (! ($n('batas', 'sb') > $n('batas', 'baik') && $n('batas', 'baik') > $n('batas', 'kktp') && $n('batas', 'kktp') > $n('batas', 'intensif'))) {
            throw ValidationException::withMessages(['batas.sb' => 'Batas harus berurutan turun: sangat baik, baik, KKTP, lalu bimbingan intensif.']);
        }
        if (! ($n('kurtilas', 'a') > $n('kurtilas', 'bp') && $n('kurtilas', 'bp') > $n('kurtilas', 'b') && $n('kurtilas', 'b') > $n('kurtilas', 'kkm'))) {
            throw ValidationException::withMessages(['kurtilas.a' => 'Batas harus berurutan turun: A, B+, B, lalu KKM.']);
        }
        $s = Sekolah::firstOrFail();
        $a = $s->aturanNilai()->keArray();
        $a['batas'] = array_map('intval', $v['batas']);
        $a['kurtilas'] = ['cara' => $v['kurtilas']['cara']] + array_map('intval', $v['kurtilas']);
        foreach (self::JENIS as $g => $jenis) {
            foreach (array_keys($jenis) as $j) {
                $a[$g][$j] = ['p' => $request->boolean("pakai.$g.$j"), 'b' => (int) ($v['bobot'][$g][$j] ?? 0)];
            }
            if (array_sum(array_map(fn ($x) => $x['p'] ? $x['b'] : 0, $a[$g])) === 0) {
                throw ValidationException::withMessages(["bobot.$g" => 'Minimal satu jenis nilai harus dihitung dengan bobot lebih dari 0.']);
            }
        }
        $a['hadir'] = ['p' => $request->boolean('pakai.hadir'), 'b' => (int) ($v['bobot']['hadir']['b'] ?? 0)] + array_map(fn ($x) => (float) $x, $v['potong']);
        $a['lain']['wali_isi'] = $request->boolean('wali_isi');
        $a['lain']['ekstrakurikuler'] = collect(preg_split('/\R/', (string) ($v['ekstrakurikuler'] ?? '')))->map(fn ($x) => trim($x))->filter()->unique()->values()->all();

        return $this->simpanAturan($s, $a);
    }

    private function simpanAturan(Sekolah $s, array $a): RedirectResponse
    {
        @set_time_limit(300);
        $n = DB::transaction(function () use ($s, $a) {
            $lama = $s->aturanNilai()->keArray();
            $s->update(['aturan' => $a]);
            $beda = fn ($x, $y) => collect($x)->filter(fn ($v, $k) => $v != $y[$k])->map(fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE))->all();
            if ($ubah = $beda($a, $lama)) {
                Catat::tulis('Mengubah aturan nilai', $s, $beda($lama, $a), $ubah);
            }

            return HitungUlang::semua();
        });

        return redirect('/sekolah#aturan')->with('pesan', 'Aturan nilai disimpan.'.($n ? " $n nilai ikut dihitung ulang. Rapor yang sudah dikunci tidak berubah." : ''));
    }

    public function ujian(Request $request): RedirectResponse
    {
        $v = $request->validate(['ujian' => ['array', 'max:20'], 'ujian.*.nama' => ['nullable', 'string', 'max:100'], 'ujian.*.pengisi' => ['required', 'in:guru,wali'], 'ujian.*.cakupan' => ['required', 'in:mapel,umum'], 'ujian.*.bobot' => ['required', 'integer', 'between:0,100']],
            ['integer' => 'Bobot berupa angka 0 sampai 100.', 'between' => 'Bobot berupa angka 0 sampai 100.'] + Sandi::PESAN);
        DB::transaction(function () use ($v, $request) {
            foreach ($v['ujian'] ?? [] as $id => $x) {
                $u = is_numeric($id) ? Ujian::find($id) : new Ujian;
                $nama = trim($x['nama'] ?? '');
                if (! $u || (! $u->exists && $nama === '')) {
                    continue;
                }
                $terisi = $u->exists && NilaiUjian::where('ujian_id', $u->id)->exists();
                if ($request->boolean("ujian.$id.hapus")) {
                    if ($terisi) {
                        throw ValidationException::withMessages(['ujian' => "$u->nama sudah punya nilai, jadi tidak bisa dihapus. Hilangkan centang Dihitung supaya tidak memengaruhi rapor."]);
                    }
                    $u->delete();
                    Catat::tulis("Menghapus ujian $u->nama", $u);

                    continue;
                }
                if ($terisi && ($x['cakupan'] !== $u->cakupan)) {
                    throw ValidationException::withMessages(['ujian' => "Cakupan $u->nama tidak bisa diganti karena sudah ada nilainya."]);
                }
                $u->fill(['nama' => $nama ?: $u->nama, 'pengisi' => $x['cakupan'] === 'umum' ? 'wali' : $x['pengisi'], 'cakupan' => $x['cakupan'], 'bobot' => (int) $x['bobot'], 'dihitung' => $request->boolean("ujian.$id.dihitung")]);
                Catat::simpan($u, ($u->exists ? 'Mengubah' : 'Menambah')." ujian $u->nama");
            }
            HitungUlang::semua();
        });

        return redirect('/sekolah#ujian')->with('pesan', 'Ujian sekolah disimpan.');
    }
}
