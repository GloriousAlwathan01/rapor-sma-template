<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\NilaiUjian;
use App\Models\Pengguna;
use App\Models\Rapor;
use App\Models\Sekolah;
use App\Rapor\Catat;
use App\Rapor\NamaKelas;
use App\Rapor\Sandi;
use App\Rapor\SusunKelas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Kelas, mapel, dan pengajar. Hanya admin. */
class SusunController extends Controller
{
    public static function tahun(Request $request): array
    {
        $daftar = Kelas::distinct()->pluck('tahun_ajaran')->push(NamaKelas::tahunSekarang())->unique()->sortDesc()->values();
        $t = $request->query('tahun');

        return [$daftar->contains($t) ? $t : NamaKelas::tahunSekarang(), $daftar];
    }

    private static function guru(): Collection
    {
        return Pengguna::where('aktif', true)->orderBy('nama')->pluck('nama', 'id');
    }

    public function daftar(Request $request): View
    {
        [$tahun, $daftar] = self::tahun($request);

        return view('susun.daftar', ['tahun' => $tahun, 'daftarTahun' => $daftar, 'kelas' => Kelas::urut(Kelas::where('tahun_ajaran', $tahun)->with('wali')->withCount(['anggota' => fn ($q) => $q->pada(2)])->get()),
            'kosong' => Mapel::whereNull('guru_id')->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran', $tahun))->with('kelas')->get()->filter(fn ($m) => $m->kurikulum === $m->kelas->kunciKurikulum())->countBy('kelas_id')]);
    }

    public function form(Request $request, ?Kelas $kelas = null): View
    {
        $kelas ??= new Kelas(['tahun_ajaran' => $request->query('tahun', NamaKelas::tahunSekarang()), 'kurikulum' => Sekolah::first()->kurikulum, 'nama' => '', 'jurusan' => '']);

        return view('susun.form', ['k' => $kelas, 'guru' => self::guru()]);
    }

    public function simpan(Request $request, ?Kelas $kelas = null): RedirectResponse
    {
        $baru = ! $kelas;
        $tahun = $baru ? $request->input('tahun_ajaran') : $kelas->tahun_ajaran;
        $v = $request->validate(($baru ? ['tahun_ajaran' => ['required', 'regex:/^20\d\d\/20\d\d$/', function ($a, $v, $gagal) {
            [$x, $y] = array_map('intval', explode('/', $v.'/0'));
            $y === $x + 1 || $gagal('Tulis seperti 2026/2027.');
        }]] : []) + ['nama' => ['required', 'string', 'max:60', Rule::unique('kelas')->where('tahun_ajaran', $tahun)->ignore($kelas?->id)], 'kurikulum' => ['required', Rule::in(array_keys(SusunKelas::KURIKULUM))], 'jurusan' => ['nullable', 'in:IPA,IPS'], 'wali_id' => ['nullable', Rule::exists('pengguna', 'id')->where('aktif', true)], 'tanggal.1' => ['nullable', 'date_format:Y-m-d'], 'tanggal.2' => ['nullable', 'date_format:Y-m-d']],
            ['tahun_ajaran.regex' => 'Tulis seperti 2026/2027.', 'nama.unique' => 'Nama kelas ini sudah ada di tahun ajaran yang sama.'] + Sandi::PESAN);
        $kenal = NamaKelas::kenali($v['nama']);
        if (! $kenal || (! $baru && $kenal['tingkat'] !== $kelas->tingkat)) {
            throw ValidationException::withMessages(['nama' => $kenal ? 'Tingkat kelas yang sudah dibuat tidak bisa diganti.' : 'Awali nama kelas dengan X, XI, atau XII. Contoh: X-1.']);
        }
        $jurusan = $v['kurikulum'] === 'k13' ? ($v['jurusan'] ?? null ?: NamaKelas::jurusan($v['nama'])) : '';
        $wali = isset($v['wali_id']) ? (int) $v['wali_id'] : null;
        $kelas = DB::transaction(function () use ($baru, $kelas, $v, $kenal, $jurusan, $wali) {
            if ($baru) {
                $k = SusunKelas::buat($v['tahun_ajaran'], $v['nama'], $kenal['tingkat'], $v['kurikulum'], $jurusan, $wali);
                $this->tanggal($k, $v);
                Catat::tulis("Membuat kelas $k->nama tahun ajaran $k->tahun_ajaran", $k);

                return $k;
            }
            if ($v['kurikulum'] !== $kelas->kurikulum || $jurusan !== $kelas->jurusan) {
                if (! $kelas->draf()) {
                    throw ValidationException::withMessages(['kurikulum' => 'Kurikulum tidak bisa diganti karena rapor kelas ini sudah diajukan atau dikunci.']);
                }
                SusunKelas::gantiKurikulum($kelas, $v['kurikulum'], $jurusan);
                Catat::tulis("Mengganti kelas $kelas->nama ke ".SusunKelas::KURIKULUM[$v['kurikulum']], $kelas);
            }
            $kelas->fill(['nama' => $v['nama'], 'wali_id' => $wali]);
            Catat::simpan($kelas, "Mengubah kelas $kelas->nama");
            $this->tanggal($kelas, $v);

            return $kelas;
        });

        return redirect("/kelas/$kelas->id/susun")->with('pesan', $baru ? "Kelas $kelas->nama dibuat lengkap dengan mapelnya. Lanjutkan dengan memilih pengajar." : "Kelas $kelas->nama disimpan.");
    }

    /** Tanggal rapor menentukan nama kepala sekolah yang tercetak. Yang sudah dikunci tidak diubah. */
    private function tanggal(Kelas $k, array $v): void
    {
        foreach ([1, 2] as $s) {
            $st = $k->status()->where('semester', $s)->first();
            if ($st && $st->status !== 'dikunci' && array_key_exists($s, $v['tanggal'] ?? [])) {
                $baru = $v['tanggal'][$s] ?: null;
                if (($st->tanggal_rapor ? substr($st->tanggal_rapor, 0, 10) : null) !== $baru) {
                    $st->tanggal_rapor = $baru;
                    Catat::simpan($st, "Mengatur tanggal rapor $k->nama semester $s");
                }
            }
        }
    }

    public function hapus(Kelas $kelas): RedirectResponse
    {
        if (Nilai::whereHas('anggota', fn ($q) => $q->where('kelas_id', $kelas->id))->exists() || ! $kelas->draf() || Rapor::whereHas('anggota', fn ($q) => $q->where('kelas_id', $kelas->id))->where('catatan', '!=', '')->exists()) {
            throw ValidationException::withMessages(['kelas' => "Kelas $kelas->nama sudah punya nilai atau catatan, jadi tidak bisa dihapus."]);
        }
        $kelas->delete();
        Catat::tulis("Menghapus kelas $kelas->nama tahun ajaran $kelas->tahun_ajaran", $kelas);

        return redirect('/susun?tahun='.urlencode($kelas->tahun_ajaran))->with('pesan', "Kelas $kelas->nama dihapus. Data muridnya tetap ada di menu Murid.");
    }

    public function mapel(Kelas $kelas): View
    {
        return view('susun.mapel', ['kelas' => $kelas, 'mapel' => $kelas->mapel()->get(), 'guru' => self::guru(), 'kelompok' => SusunKelas::KELOMPOK[$kelas->kurikulum], 'tambah' => SusunKelas::pilihanMapel($kelas),
            'terisi' => Nilai::whereIn('mapel_id', $kelas->mapel()->pluck('id'))->groupBy('mapel_id')->selectRaw('mapel_id, count(*) as n')->pluck('n', 'mapel_id')]);
    }

    public function simpanMapel(Request $request, Kelas $kelas): RedirectResponse
    {
        $v = $request->validate(['mapel' => ['required', 'array'], 'mapel.*.nama' => ['required', 'string', 'max:255', 'distinct:ignore_case'], 'mapel.*.kelompok' => ['required', Rule::in(array_keys(SusunKelas::KELOMPOK[$kelas->kurikulum]))], 'mapel.*.guru_id' => ['nullable', 'integer']],
            ['distinct' => 'Ada dua mapel dengan nama yang sama.'] + Sandi::PESAN);
        $guru = self::guru();
        $n = DB::transaction(function () use ($v, $kelas, $guru) {
            $n = 0;
            foreach ($kelas->mapel()->get() as $m) {
                if (! $x = $v['mapel'][$m->id] ?? null) {
                    continue;
                }
                $g = isset($x['guru_id']) ? (int) $x['guru_id'] : null;
                if ($g && $g !== $m->guru_id && ! isset($guru[$g])) {
                    throw ValidationException::withMessages(['mapel' => 'Guru yang dipilih tidak ditemukan atau akunnya nonaktif.']);
                }
                $m->fill(['nama' => $m->agama ? $m->nama : trim($x['nama']), 'kelompok' => $x['kelompok'], 'guru_id' => $g]);
                if ($m->isDirty()) {
                    $lama = $guru[$m->getOriginal('guru_id')] ?? null;
                    $ubah = $m->isDirty('guru_id');
                    $dari = array_diff_key($m->only(array_keys($m->getDirty())), ['guru_id' => 1]);
                    $asal = array_intersect_key($m->getOriginal(), $dari);
                    $m->save();
                    Catat::tulis("Mengubah mapel $m->nama di $kelas->nama", $m, $asal + ($ubah ? ['pengajar' => $lama] : []), $dari + ($ubah ? ['pengajar' => $guru[$g] ?? null] : []));
                    $n++;
                }
            }

            return $n;
        });

        return back()->with('pesan', $n ? "$n mapel diperbarui." : 'Tidak ada yang berubah.');
    }

    public function tambahMapel(Request $request, Kelas $kelas): RedirectResponse
    {
        $nama = trim((string) ($request->input('lain') ?: $request->input('nama')));
        if ($nama === '' || mb_strlen($nama) > 255) {
            throw ValidationException::withMessages(['nama' => 'Pilih mapel, atau tulis nama mapel lain.']);
        }
        if ($kelas->mapel()->get()->contains(fn ($m) => mb_strtolower($m->nama) === mb_strtolower($nama))) {
            throw ValidationException::withMessages(['nama' => "$nama sudah ada di kelas ini."]);
        }
        if (! $kelas->draf(1) && ! $kelas->draf(2)) {
            throw ValidationException::withMessages(['nama' => 'Rapor kelas ini sudah diajukan atau dikunci.']);
        }
        $m = SusunKelas::tambahMapel($kelas, $nama, ...SusunKelas::kelompokBawaan($kelas, $nama));
        Catat::tulis("Menambah mapel $nama di $kelas->nama", $m);

        return back()->with('pesan', "$nama ditambahkan.");
    }

    public function hapusMapel(Kelas $kelas, Mapel $mapel): RedirectResponse
    {
        if (Nilai::where('mapel_id', $mapel->id)->exists() || NilaiUjian::where('mapel_id', $mapel->id)->exists()) {
            throw ValidationException::withMessages(['mapel' => "$mapel->nama sudah punya nilai, jadi tidak bisa dihapus."]);
        }
        $mapel->delete();
        Catat::tulis("Menghapus mapel $mapel->nama dari $kelas->nama", $mapel);

        return back()->with('pesan', "$mapel->nama dihapus dari kelas ini.");
    }

    public function salinPengajar(Kelas $kelas): RedirectResponse
    {
        $n = SusunKelas::salinPengajar($kelas);
        if ($n) {
            Catat::tulis("Menyalin pengajar $kelas->nama ke kelas setingkat, $n mapel terisi", $kelas);
        }

        return back()->with('pesan', $n ? "$n pengajar disalin ke kelas setingkat. Yang sudah terisi tidak diganti." : 'Tidak ada yang disalin. Kelas setingkat belum ada atau pengajarnya sudah terisi.');
    }
}
