<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Rapor\Catat;
use App\Rapor\NamaKelas;
use App\Rapor\SusunKelas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Murid didaftarkan ke kelas baru di tahun ajaran berikutnya. Kelas dan nilai lama tidak disentuh. */
class KenaikanController extends Controller
{
    public function daftar(Request $request): View
    {
        [$tahun, $daftar] = SusunController::tahun($request);
        $kelas = Kelas::urut(Kelas::where('tahun_ajaran', $tahun)->with(['wali', 'status', 'anggota' => fn ($q) => $q->pada(2)])->get());
        $sudah = $this->sudah($tahun, $kelas->flatMap->anggota->pluck('murid_id'));

        return view('kenaikan.daftar', ['tahun' => $tahun, 'berikut' => NamaKelas::tahunBerikutnya($tahun), 'daftarTahun' => $daftar, 'kelas' => $kelas, 'sudah' => $sudah]);
    }

    /** @return Collection<int, string> murid_id => nama kelas di tahun ajaran berikutnya */
    private function sudah(string $tahun, Collection $murid): Collection
    {
        return AnggotaKelas::whereIn('murid_id', $murid)->pada(2)->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran', NamaKelas::tahunBerikutnya($tahun)))->with('kelas')->get()->mapWithKeys(fn ($a) => [$a->murid_id => $a->kelas->nama]);
    }

    public function form(Kelas $kelas): View
    {
        $anggota = $kelas->anggotaPada(2)->with(['murid', 'rapor' => fn ($q) => $q->where('semester', 2)])->get()->sortBy('murid.nama');

        return view('kenaikan.form', ['kelas' => $kelas, 'berikut' => NamaKelas::tahunBerikutnya($kelas->tahun_ajaran), 'anggota' => $anggota, 'sudah' => $this->sudah($kelas->tahun_ajaran, $anggota->pluck('murid_id')), 'naik' => NamaKelas::naik($kelas->nama, $kelas->tingkat),
            'awal' => fn ($a) => preg_match('/^(Tinggal|Tidak lulus)/i', $a->rapor->first()->putusan ?? '') ? 'tinggal' : 'naik']);
    }

    public function simpan(Request $request, Kelas $kelas): RedirectResponse
    {
        $akhir = $kelas->tingkat === 12;
        $v = $request->validate(['putusan' => ['required', 'array'], 'putusan.*' => ['required', Rule::in(['naik', 'tinggal', 'lewat'])], 'kelas_naik' => ['nullable', 'string', 'max:60'], 'kelas_tinggal' => ['nullable', 'string', 'max:60']], ['required' => 'Bagian ini wajib diisi.']);
        $tahun = NamaKelas::tahunBerikutnya($kelas->tahun_ajaran);
        $hasil = DB::transaction(function () use ($v, $kelas, $akhir, $tahun) {
            $anggota = $kelas->anggotaPada(2)->get()->keyBy('id');
            $sudah = $this->sudah($kelas->tahun_ajaran, $anggota->pluck('murid_id'));
            $hasil = ['naik' => 0, 'tinggal' => 0];
            $tujuan = [];
            foreach ($v['putusan'] as $id => $p) {
                $a = $anggota->get($id);
                if (! $a || isset($sudah[$a->murid_id]) || $p === 'lewat' || ($akhir && $p === 'naik')) {
                    continue;
                }
                $tujuan[$p] ??= $this->tujuan($kelas, $tahun, $p, trim($v["kelas_$p"] ?? ''));
                AnggotaKelas::create(['kelas_id' => $tujuan[$p]->id, 'murid_id' => $a->murid_id]);
                $hasil[$p]++;
            }
            if (array_sum($hasil)) {
                Catat::tulis("Kenaikan kelas $kelas->nama ke $tahun: {$hasil['naik']} naik, {$hasil['tinggal']} tinggal", $kelas);
            }

            return $hasil;
        });

        return redirect('/kenaikan?tahun='.urlencode($kelas->tahun_ajaran))->with('pesan', array_sum($hasil) ? "Kelas $kelas->nama selesai: {$hasil['naik']} naik, {$hasil['tinggal']} tinggal. Nilai lama tidak berubah." : "Tidak ada murid $kelas->nama yang didaftarkan ke $tahun.");
    }

    private function tujuan(Kelas $dari, string $tahun, string $putusan, string $nama): Kelas
    {
        $tingkat = $dari->tingkat + ($putusan === 'naik' ? 1 : 0);
        $k = NamaKelas::kenali($nama);
        if (! $k || $k['tingkat'] !== $tingkat) {
            throw ValidationException::withMessages(["kelas_$putusan" => 'Nama kelasnya harus diawali '.NamaKelas::ROMAWI[$tingkat].'. Contoh: '.NamaKelas::ROMAWI[$tingkat].'-1.']);
        }
        $ada = Kelas::where('tahun_ajaran', $tahun)->get()->first(fn ($x) => NamaKelas::kunci($x->nama) === $k['kunci']);
        if ($ada) {
            return $ada;
        }
        /* susunan mapel, TP, dan pengajar disalin dari kelas bernama sama tahun ini, atau kelas lain yang setingkat */
        $setingkat = Kelas::where('tahun_ajaran', $dari->tahun_ajaran)->where('tingkat', $tingkat)->where('kurikulum', $dari->kurikulum)->where('jurusan', $dari->jurusan)->get();

        return SusunKelas::buat($tahun, $nama, $tingkat, $dari->kurikulum, $dari->jurusan, null, $setingkat->first(fn ($x) => NamaKelas::kunci($x->nama) === $k['kunci']) ?? $setingkat->first());
    }
}
