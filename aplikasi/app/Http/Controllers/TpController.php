<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MapelPilihan;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\TujuanPembelajaran;
use App\Rapor\Acuan;
use App\Rapor\Catat;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Tujuan pembelajaran per mapel dan mapel pilihan per murid. */
class TpController extends Controller
{
    public function form(Request $request, Kelas $kelas, Mapel $mapel): View
    {
        Gate::authorize('lihat', $mapel);
        abort_if($kelas->kurikulum === 'k13', 404);
        $s = KelasController::semester($request);
        $agama = $mapel->agama && in_array($request->query('agama'), Acuan::ambil('agama'), true) ? $request->query('agama') : '';

        return view('tp', ['kelas' => $kelas, 'mapel' => $mapel, 'semester' => $s, 'agama' => $agama, 'daftarAgama' => Acuan::ambil('agama'), 'boleh' => Gate::allows('ubahTp', [$mapel, $s]),
            'tp' => $mapel->tujuan()->where(['semester' => $s, 'agama' => $agama])->get(), 'setingkat' => $this->setingkat($request, $kelas, $mapel, $s)]);
    }

    /** Kelas lain yang mapelnya sama dan boleh diubah orang ini. */
    private function setingkat(Request $request, Kelas $kelas, Mapel $mapel, int $s)
    {
        return Mapel::where('nama', $mapel->nama)->where('kurikulum', $mapel->kurikulum)->whereKeyNot($mapel->id)->whereHas('kelas', fn ($q) => $q->where(['tahun_ajaran' => $kelas->tahun_ajaran, 'tingkat' => $kelas->tingkat, 'kurikulum' => $kelas->kurikulum]))->with('kelas.status')->get()->filter(fn ($m) => $request->user()->can('ubahTp', [$m, $s]));
    }

    public function simpan(Request $request, Kelas $kelas, Mapel $mapel): RedirectResponse
    {
        $v = $request->validate(['semester' => ['required', 'in:1,2'], 'agama' => ['nullable', Rule::in($mapel->agama ? Acuan::ambil('agama') : [])], 'tp' => ['array', 'max:20'], 'tp.*' => ['nullable', 'string', 'max:500'], 'salin' => ['array']], ['tp.*.max' => 'Satu tujuan pembelajaran maksimal 500 huruf.']);
        $s = (int) $v['semester'];
        Gate::authorize('ubahTp', [$mapel, $s]);
        abort_if($kelas->kurikulum === 'k13', 404);
        $agama = $v['agama'] ?? '';
        $isi = collect($v['tp'] ?? [])->map(fn ($t) => rtrim(trim(preg_replace('/\s+/u', ' ', (string) $t)), '.'))->filter();
        if ($isi->map(fn ($t) => mb_strtolower($t))->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['tp' => 'Ada dua tujuan pembelajaran yang sama.']);
        }
        $n = DB::transaction(function () use ($request, $kelas, $mapel, $s, $agama, $isi) {
            $lama = $mapel->tujuan()->where(['semester' => $s, 'agama' => $agama])->get()->keyBy('id');
            $sebelum = $lama->pluck('isi')->implode('; ');
            $buang = $lama->keys()->diff($isi->keys());
            if (NilaiTp::whereIn('tujuan_pembelajaran_id', $buang)->exists()) {
                throw ValidationException::withMessages(['tp' => 'Ada TP yang sudah punya nilai, jadi tidak bisa dihapus. Ubah kalimatnya, atau kosongkan nilainya dulu.']);
            }
            TujuanPembelajaran::whereIn('id', $buang)->delete();
            $i = 0;
            foreach ($isi as $id => $t) {
                $x = $lama->get($id) ?? new TujuanPembelajaran(['mapel_id' => $mapel->id, 'semester' => $s, 'agama' => $agama]);
                if ($x->exists && $x->isi !== $t) {
                    $this->gantiTanda($mapel, $s, $x->isi, $t);
                }
                $x->fill(['isi' => $t, 'urutan' => $i++])->save();
            }
            if ($sebelum !== $isi->implode('; ')) {
                Catat::tulis("Mengubah tujuan pembelajaran $mapel->nama $kelas->nama semester $s", $mapel, ['tp' => $sebelum], ['tp' => $isi->implode('; ')]);
            }
            $n = 0;
            foreach ($this->setingkat($request, $kelas, $mapel, $s)->whereIn('id', array_map('intval', (array) $request->input('salin'))) as $m) {
                $t = $m->tujuan()->where(['semester' => $s, 'agama' => $agama]);
                if (NilaiTp::whereIn('tujuan_pembelajaran_id', $t->pluck('id'))->exists()) {
                    continue;
                }
                $m->tujuan()->where(['semester' => $s, 'agama' => $agama])->reorder()->delete();
                TujuanPembelajaran::insert($isi->values()->map(fn ($x, $i) => ['mapel_id' => $m->id, 'semester' => $s, 'agama' => $agama, 'urutan' => $i, 'isi' => $x])->all());
                Catat::tulis("Menyalin tujuan pembelajaran $m->nama dari $kelas->nama ke {$m->kelas->nama} semester $s", $m);
                $n++;
            }

            return $n;
        });
        $minta = count((array) $request->input('salin'));

        return back()->with('pesan', 'Tujuan pembelajaran disimpan'.($n ? " dan disalin ke $n kelas" : '').'.'.($minta > $n ? ' '.($minta - $n).' kelas dilewati karena TP-nya sudah punya nilai.' : ''));
    }

    /** Tanda "dikuasai" dan "perlu ditingkatkan" menyimpan kalimat TP, jadi ikut diganti. */
    private function gantiTanda(Mapel $m, int $s, string $dari, string $ke): void
    {
        foreach (Nilai::where(['mapel_id' => $m->id, 'semester' => $s])->whereNotNull('tanda_tp')->get() as $n) {
            $n->tanda_tp = collect($n->tanda_tp)->map(fn ($l) => array_map(fn ($x) => $x === $dari ? $ke : $x, (array) $l))->all();
            $n->isDirty() && $n->save();
        }
    }

    public function pilihan(Request $request, Kelas $kelas): View
    {
        Gate::authorize('lihatSemua', $kelas);
        $s = KelasController::semester($request);

        return view('pilihan', ['kelas' => $kelas, 'semester' => $s, 'mapel' => $kelas->mapel()->where('kelompok', 'pilihan')->get(), 'boleh' => Gate::allows('aturPilihan', [$kelas, $s]),
            'anggota' => $kelas->anggotaPada($s)->with('murid')->get()->sortBy('murid.nama'), 'pilih' => MapelPilihan::where('semester', $s)->whereIn('anggota_id', $kelas->anggota()->pluck('id'))->get()->groupBy('anggota_id')->map->pluck('mapel_id')]);
    }

    public function simpanPilihan(Request $request, Kelas $kelas): RedirectResponse
    {
        $s = (int) $request->validate(['semester' => ['required', 'in:1,2'], 'pilih' => ['array'], 'pilih.*' => ['array']])['semester'];
        Gate::authorize('aturPilihan', [$kelas, $s]);
        DB::transaction(function () use ($request, $kelas, $s) {
            $mapel = $kelas->mapel()->where('kelompok', 'pilihan')->pluck('nama', 'id');
            $ubah = 0;
            foreach ($kelas->anggotaPada($s)->with('murid')->get() as $a) {
                $baru = collect($request->input("pilih.$a->id", []))->map(fn ($x) => (int) $x)->filter(fn ($x) => isset($mapel[$x]))->unique();
                $lama = MapelPilihan::where(['anggota_id' => $a->id, 'semester' => $s])->whereIn('mapel_id', $mapel->keys())->pluck('mapel_id');
                $lepas = $lama->diff($baru);
                if ($isi = Nilai::where(['anggota_id' => $a->id, 'semester' => $s])->whereIn('mapel_id', $lepas)->whereNotNull('akhir')->first()) {
                    throw ValidationException::withMessages(['pilih' => "{$a->murid->nama} sudah punya nilai {$mapel[$isi->mapel_id]}, jadi pilihannya tidak bisa dilepas."]);
                }
                MapelPilihan::where(['anggota_id' => $a->id, 'semester' => $s])->whereIn('mapel_id', $lepas)->delete();
                MapelPilihan::insert($baru->diff($lama)->map(fn ($m) => ['anggota_id' => $a->id, 'mapel_id' => $m, 'semester' => $s])->values()->all());
                $s === 1 && MapelPilihan::lanjutkan($a->id);
                $ubah += (int) ($lepas->isNotEmpty() || $baru->diff($lama)->isNotEmpty());
            }
            $ubah && Catat::tulis("Mengatur mapel pilihan $ubah murid di $kelas->nama semester $s", $kelas);
        });

        return back()->with('pesan', 'Mapel pilihan disimpan.'.($s === 1 ? ' Murid yang belum punya pilihan di semester 2 memakai pilihan yang sama.' : ''));
    }
}
