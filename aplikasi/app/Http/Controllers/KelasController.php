<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\KirimanNilai;
use App\Models\Mapel;
use App\Models\MapelPilihan;
use App\Models\Nilai;
use App\Rapor\Acuan;
use App\Rapor\KolomNilai;
use App\Rapor\Lembar;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** Menampilkan kelas, mapel, dan murid. Penyimpanannya ada di IsianController. */
class KelasController extends Controller
{
    public function beranda(Request $request): View
    {
        $p = $request->user();
        $daftarTahun = $p->kelasTerlihat()->distinct()->orderByDesc('tahun_ajaran')->pluck('tahun_ajaran');
        $tahun = $daftarTahun->contains($request->query('tahun')) ? $request->query('tahun') : $daftarTahun->first();
        $semester = self::semester($request);
        $kelas = Kelas::urut($p->kelasTerlihat()->where('tahun_ajaran', $tahun)->with('wali', 'status', 'semuaMapel')->withCount(['anggota' => fn ($q) => $q->pada($semester)])->get());
        $mapel = $kelas->flatMap(fn ($k) => $this->mapelTerlihat($request, $k));
        $isi = $this->kemajuan($mapel, $kelas, $semester);

        return view('beranda', ['kelas' => $kelas, 'isi' => $isi, 'tahun' => $tahun, 'daftarTahun' => $daftarTahun, 'semester' => $semester,
            'ajar' => $mapel->where('guru_id', $p->id), 'mapel' => $mapel->groupBy('kelas_id')]);
    }

    public function kelas(Request $request, Kelas $kelas): View
    {
        Gate::authorize('lihat', $kelas);
        $semester = self::semester($request);
        $kelas->load('wali', 'status.diajukanOleh', 'status.dikunciOleh', 'semuaMapel.guru')->loadCount(['anggota' => fn ($q) => $q->pada($semester)]);
        $mapel = $this->mapelTerlihat($request, $kelas);
        $penuh = Gate::allows('lihatSemua', $kelas);

        return view('kelas', ['kelas' => $kelas, 'semester' => $semester, 'mapel' => $mapel, 'isi' => $this->kemajuan($mapel, collect([$kelas]), $semester), 'penuh' => $penuh,
            'lembar' => $penuh ? Lembar::kelas($kelas, $semester) : collect()]);
    }

    public function mapel(Request $request, Kelas $kelas, Mapel $mapel): View
    {
        Gate::authorize('lihat', $mapel);
        $semester = self::semester($request);
        $mapel->setRelation('kelas', $kelas);
        $g = KolomNilai::kelompok($kelas, $mapel, $semester);

        return view('mapel', ['kelas' => $kelas, 'mapel' => $mapel, 'semester' => $semester, 'kurtilas' => $kelas->kurikulum === 'k13', 'kelompok' => $g, 'rumus' => ($l = $g->first()['lembar']?->first() ?? null) ? KolomNilai::rumus($l->aturan, $l->kurtilas) : '', 'kiriman' => KirimanNilai::where(['mapel_id' => $mapel->id, 'semester' => $semester])->first(),
            'boleh' => Gate::allows('isi', [$mapel, $semester]), 'bolehTarik' => Gate::allows('bukaKiriman', [$mapel, $semester])]);
    }

    public function murid(Request $request, Kelas $kelas, AnggotaKelas $anggota): View
    {
        Gate::authorize('lihatSemua', $kelas);
        $semester = self::semester($request);
        $semua = Lembar::kelas($kelas, $semester);
        $l = $semua->get($anggota->id);
        $p = $request->user();

        return view('murid', ['kelas' => $kelas, 'murid' => $anggota->murid, 'anggota' => $anggota, 'semester' => $semester, 'l' => $l, 'semua' => $semua, 'boleh' => Gate::allows('isiRapor', [$kelas, $semester]),
            'bolehMapel' => $l ? $l->mapel->filter(fn ($m) => $p->can('isi', [$m->setRelation('kelas', $kelas), $semester]))->pluck('id')->all() : [], 'dikirim' => KirimanNilai::whereIn('mapel_id', $kelas->mapel()->pluck('id'))->where('semester', $semester)->pluck('mapel_id')->all(),
            'dimensi' => array_column(Acuan::ambil('dimensi'), 0), 'predikat' => Acuan::ambil('predikat')]);
    }

    public static function semester(Request $request): int
    {
        $s = (int) $request->query('semester');

        return in_array($s, [1, 2], true) ? $s : (now()->month >= 7 ? 1 : 2);
    }

    /** Guru mapel tidak boleh melihat kemajuan mapel guru lain. */
    private function mapelTerlihat(Request $request, Kelas $k): Collection
    {
        $m = $k->semuaMapel->where('kurikulum', $k->kunciKurikulum());

        return $request->user()->can('lihatSemua', $k) ? $m : $m->where('guru_id', $request->user()->id);
    }

    /** @return Collection<int, array{terisi: int, target: int, rata: ?float, dikirim: bool}> per mapel */
    private function kemajuan(Collection $mapel, Collection $kelas, int $semester): Collection
    {
        $id = $mapel->pluck('id');
        $aktif = AnggotaKelas::whereIn('kelas_id', $kelas->pluck('id'))->pada($semester)->select('id');
        $nilai = Nilai::whereIn('mapel_id', $id)->whereIn('anggota_id', $aktif)->where('semester', $semester)->whereNotNull('akhir')->groupBy('mapel_id')->selectRaw('mapel_id, count(*) as n, avg(akhir) as rata')->get()->keyBy('mapel_id');
        $pilihan = MapelPilihan::whereIn('mapel_id', $id)->whereIn('anggota_id', $aktif)->where('semester', $semester)->groupBy('mapel_id')->selectRaw('mapel_id, count(*) as n')->pluck('n', 'mapel_id');
        $kirim = KirimanNilai::whereIn('mapel_id', $id)->where('semester', $semester)->pluck('mapel_id')->flip();
        $murid = $kelas->pluck('anggota_count', 'id');

        return $mapel->mapWithKeys(fn ($m) => [$m->id => ['terisi' => (int) ($nilai[$m->id]->n ?? 0), 'target' => (int) ($m->kelompok === 'pilihan' ? ($pilihan[$m->id] ?? 0) : $murid[$m->kelas_id]),
            'rata' => isset($nilai[$m->id]) ? (float) $nilai[$m->id]->rata : null, 'dikirim' => isset($kirim[$m->id])]]);
    }
}
