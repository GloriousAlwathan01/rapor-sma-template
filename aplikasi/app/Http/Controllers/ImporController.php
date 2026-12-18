<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Murid;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Rapor\Catat;
use App\Rapor\Excel\Baca;
use App\Rapor\Excel\Daftar;
use App\Rapor\Excel\RaporLama;
use App\Rapor\Excel\Tulis;
use App\Rapor\ImporMurid;
use App\Rapor\NamaKelas;
use App\Rapor\Sandi;
use App\Rapor\SusunKelas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Unggah, tinjau, baru simpan. Isi file disimpan terenkripsi sampai disetujui, paling lama 30 menit. */
class ImporController extends Controller
{
    public function format(string $jenis, ?Kelas $kelas = null): Response
    {
        if ($jenis === 'guru') {
            return $this->unduh('Format Data Guru.xlsx', Tulis::lembar('Guru', 'Yang wajib hanya nama. Wali kelas diisi nama kelasnya, contoh X-1, dan kelasnya harus sudah dibuat.', [['Nama lengkap dan gelar', 36], ['NIP', 24], ['Wali kelas', 14]], []));
        }
        $kolom = collect(Murid::IDENTITAS)->map(fn ($l, $k) => [$l, $k === 'nama' ? 30 : (str_starts_with($k, 'alamat') ? 32 : 17)])->values()->all();
        $baris = $kelas ? $kelas->anggotaPada(2)->with('murid')->get()->pluck('murid')->sortBy('nama')->map(fn ($m) => [$kelas->nama, ...array_map(fn ($k) => in_array($k, Murid::TANGGAL, true) && $m->$k ? substr($m->$k, 0, 10) : $m->$k, array_keys(Murid::IDENTITAS))]) : [];
        $petunjuk = 'Yang wajib hanya Kelas dan Nama lengkap. Contoh kelas: X-1. Contoh tanggal: 21/05/2010. Murid dikenali dari NISN, jadi file ini bisa diisi ulang dan diimpor lagi.';

        return $this->unduh($kelas ? 'Data Murid '.preg_replace('/[^\pL\pN._ -]/u', '-', $kelas->nama).'.xlsx' : 'Format Data Murid.xlsx', Tulis::lembar('Murid', $petunjuk, [['Kelas', 12], ...$kolom], $baris));
    }

    private function unduh(string $nama, string $isi): Response
    {
        return response($isi, 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => "attachment; filename=\"$nama\"; filename*=UTF-8''".rawurlencode($nama)]);
    }

    public function form(Request $request): View
    {
        [$tahun, $daftar] = SusunController::tahun($request);

        return view('murid.impor', ['tahun' => $tahun, 'daftarTahun' => $daftar->push(NamaKelas::tahunBerikutnya(NamaKelas::tahunSekarang()))->unique()->sortDesc(), 'kelas' => Kelas::find($request->query('kelas'))]);
    }

    private function baca(Request $request): array
    {
        $request->validate(['file' => ['required', 'file', 'max:15360']], ['file.required' => 'Pilih file Excel-nya dulu.', 'file.uploaded' => 'File gagal diunggah. Ukurannya mungkin melebihi batas server.', 'file.max' => 'File maksimal 15 MB.']);
        try {
            return Baca::berkas($request->file('file')->getRealPath());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
    }

    private function simpanSementara(Request $request, array $isi): void
    {
        Cache::put('impor-'.$request->user()->id, Crypt::encryptString(json_encode($isi)), now()->addMinutes(30));
    }

    private function ambilSementara(Request $request, string $jenis): ?array
    {
        $x = Cache::get('impor-'.$request->user()->id);
        $x = $x ? json_decode(Crypt::decryptString($x), true) : null;

        return ($x['jenis'] ?? '') === $jenis ? $x : null;
    }

    public function unggahMurid(Request $request): RedirectResponse
    {
        $v = $request->validate(['tahun' => ['required', 'regex:/^20\d\d\/20\d\d$/'], 'kelas' => ['nullable', 'exists:kelas,id']]);
        $buku = $this->baca($request);
        $kelas = isset($v['kelas']) ? Kelas::find($v['kelas']) : null;
        try {
            ImporMurid::rencana($buku, $kelas->tahun_ajaran ?? $v['tahun'], $kelas);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
        $this->simpanSementara($request, ['jenis' => 'murid', 'tahun' => $kelas->tahun_ajaran ?? $v['tahun'], 'kelas' => $kelas?->id, 'nama' => $request->file('file')->getClientOriginalName(), 'buku' => $buku]);

        return redirect('/impor/murid/tinjau');
    }

    public function tinjauMurid(Request $request): View|RedirectResponse
    {
        if (! $x = $this->ambilSementara($request, 'murid')) {
            return redirect('/impor/murid')->withErrors(['file' => 'Belum ada file yang ditinjau, atau sudah lewat 30 menit. Unggah lagi.']);
        }

        return view('murid.tinjau', ['r' => ImporMurid::rencana($x['buku'], $x['tahun'], $x['kelas'] ? Kelas::find($x['kelas']) : null), 'tahun' => $x['tahun'], 'file' => $x['nama'], 'kurikulum' => Sekolah::first()->kurikulum, 'kelas' => Kelas::urut(Kelas::where('tahun_ajaran', $x['tahun'])->get())]);
    }

    public function simpanMurid(Request $request): RedirectResponse
    {
        if (! $x = $this->ambilSementara($request, 'murid')) {
            return redirect('/impor/murid')->withErrors(['file' => 'Waktu tinjau sudah lewat 30 menit. Unggah lagi.']);
        }
        $v = $request->validate(['kurikulum' => ['nullable', Rule::in(array_keys(SusunKelas::KURIKULUM))], 'tanpa' => ['nullable', Rule::exists('kelas', 'id')->where('tahun_ajaran', $x['tahun'])]]);
        @set_time_limit(300);
        $h = ImporMurid::jalankan($x['buku'], $x['tahun'], $v['kurikulum'] ?? Sekolah::first()->kurikulum, isset($v['tanpa']) ? Kelas::find($v['tanpa']) : null, $x['kelas'] ? Kelas::find($x['kelas']) : null);
        Cache::forget('impor-'.$request->user()->id);

        return redirect('/susun?tahun='.urlencode($x['tahun']))->with('pesan', "{$h['baru']} murid baru, {$h['ubah']} diperbarui".($h['kelas'] ? ", {$h['kelas']} kelas dibuat" : '').($h['lewat'] ? ", {$h['lewat']} dilewati karena tanpa kelas" : '').'.');
    }

    public function unggahLama(Request $request): RedirectResponse
    {
        try {
            $r = RaporLama::baca($this->baca($request));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
        $this->simpanSementara($request, ['jenis' => 'lama', 'isi' => $r, 'nama' => $request->file('file')->getClientOriginalName()]);

        return redirect('/impor/lama/tinjau');
    }

    public function tinjauLama(Request $request): View|RedirectResponse
    {
        return ($x = $this->ambilSementara($request, 'lama')) ? view('murid.tinjau-lama', ['r' => $x['isi'], 'file' => $x['nama']] + ['p' => RaporLama::periksa($x['isi'])]) : redirect('/impor/lama')->withErrors(['file' => 'Belum ada file yang ditinjau, atau sudah lewat 30 menit. Unggah lagi.']);
    }

    public function simpanLama(Request $request): RedirectResponse
    {
        if (! $x = $this->ambilSementara($request, 'lama')) {
            return redirect('/impor/lama')->withErrors(['file' => 'Waktu tinjau sudah lewat 30 menit. Unggah lagi.']);
        }
        @set_time_limit(300);
        try {
            $h = RaporLama::simpan($x['isi']);
        } catch (InvalidArgumentException $e) {
            return redirect('/impor/lama')->withErrors(['file' => $e->getMessage()]);
        }
        Cache::forget('impor-'.$request->user()->id);

        return redirect("/kelas/{$h['kelas']->id}?semester={$x['isi']['semester']}")->with('pesan', "{$h['murid']} rapor diimpor ke kelas {$h['kelas']->nama}.".($h['lewat'] ? ' Dilewati: '.implode('; ', $h['lewat']).'.' : ''));
    }

    public function batal(Request $request): RedirectResponse
    {
        Cache::forget('impor-'.$request->user()->id);

        return redirect('/susun')->with('pesan', 'Impor dibatalkan. Tidak ada yang disimpan.');
    }

    public function unggahGuru(Request $request): RedirectResponse
    {
        $daftar = Daftar::ambil($this->baca($request), Daftar::GURU, 1);
        if (! $daftar['baris']) {
            throw ValidationException::withMessages(['file' => 'Kolom nama tidak ditemukan. Pastikan ada judul kolom "Nama".']);
        }
        $ada = Pengguna::pluck('nama')->map(fn ($n) => mb_strtolower($n))->flip();
        $nip = Pengguna::whereNotNull('nip')->pluck('nama', 'nip');
        $isi = $galat = [];
        $sudah = 0;
        foreach ($daftar['baris'] as ['di' => $di, 'isi' => $o]) {
            $nama = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($o['nama'] ?? ''))), 0, 200);
            if (! preg_match('/\pL/u', $nama)) {
                continue;
            }
            if (isset($ada[mb_strtolower($nama)])) {
                $sudah++;

                continue;
            }
            $ada[mb_strtolower($nama)] = 1;
            $n = trim((string) ($o['nip'] ?? ''));
            if ($n !== '' && (! is_string($o['nip']) && strlen($n) > 15)) {
                $galat[] = "$di: NIP $nama tersimpan sebagai angka di Excel sehingga digitnya berubah. Isi NIP-nya lewat halaman akun";
                $n = '';
            } elseif ($n !== '' && isset($nip[$n])) {
                $galat[] = "$di: NIP $n sudah dipakai {$nip[$n]}, jadi dikosongkan";
                $n = '';
            }
            if ($n !== '') {
                $nip[$n] = $nama;
            }
            $isi[] = ['nama' => $nama, 'nip' => mb_substr($n, 0, 30), 'wali' => trim((string) ($o['wali'] ?? '')), 'di' => $di];
        }
        if (! $isi) {
            return redirect('/akun')->with('pesan', 'Semua guru di file itu sudah terdaftar.');
        }
        $this->simpanSementara($request, ['jenis' => 'guru', 'isi' => $isi, 'galat' => $galat, 'sudah' => $sudah]);

        return redirect('/impor/guru/tinjau');
    }

    private static function kelasWali(): \Illuminate\Support\Collection
    {
        return Kelas::where('tahun_ajaran', NamaKelas::tahunSekarang())->get()->keyBy(fn ($k) => NamaKelas::kunci($k->nama));
    }

    public function tinjauGuru(Request $request): View|RedirectResponse
    {
        return ($x = $this->ambilSementara($request, 'guru')) ? view('akun.tinjau', $x + ['kelas' => self::kelasWali()]) : redirect('/akun')->withErrors(['file' => 'Belum ada file yang ditinjau, atau sudah lewat 30 menit. Unggah lagi.']);
    }

    public function simpanGuru(Request $request): RedirectResponse
    {
        if (! $x = $this->ambilSementara($request, 'guru')) {
            return redirect('/akun')->withErrors(['file' => 'Waktu tinjau sudah lewat 30 menit. Unggah lagi.']);
        }
        @set_time_limit(300);
        $akun = DB::transaction(function () use ($x) {
            $kelas = self::kelasWali();
            $akun = [];
            foreach ($x['isi'] as $g) {
                if (Pengguna::where('nama', $g['nama'])->exists()) {
                    continue;
                }
                $s = Sandi::acak();
                $p = Pengguna::create(['nama' => $g['nama'], 'nip' => $g['nip'] ?: null, 'nama_pengguna' => Pengguna::namaBaru($g['nama']), 'kata_sandi' => $s, 'wajib_ganti_sandi' => true]);
                if ($g['wali'] !== '' && ($k = $kelas[NamaKelas::kunci($g['wali'])] ?? null) && ! $k->wali_id) {
                    $k->update(['wali_id' => $p->id]);
                }
                $akun[] = ['nama' => $p->nama, 'nama_pengguna' => $p->nama_pengguna, 'sandi' => $s];
            }
            Catat::tulis('Mengimpor '.count($akun).' guru dari Excel');

            return $akun;
        });
        Cache::forget('impor-'.$request->user()->id);

        return redirect('/akun')->with('daftarSandi', $akun);
    }
}
