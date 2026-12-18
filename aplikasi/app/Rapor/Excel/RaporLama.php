<?php

namespace App\Rapor\Excel;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Murid;
use App\Models\Nilai;
use App\Models\Pengguna;
use App\Models\Rapor;
use App\Rapor\Catat;
use App\Rapor\ImporMurid;
use App\Rapor\Lembar;
use App\Rapor\NamaKelas;
use App\Rapor\SusunKelas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Excel rapor Kurikulum 2013 satu kelas: lembar DATA SISWA, SIKAP, EKSDH, RAPORT SIKAP, dan satu lembar per mapel. */
final class RaporLama
{
    private const LEMBAR = ['PAI' => 'Pendidikan Agama dan Budi Pekerti', 'PKN' => 'Pendidikan Pancasila dan Kewarganegaraan', 'BIN' => 'Bahasa Indonesia', 'MTK(WAJIB)' => 'Matematika (Wajib)', 'MTK UMUM' => 'Matematika (Wajib)', 'SJR IND' => 'Sejarah Indonesia', 'BIG' => 'Bahasa Inggris', 'SBK' => 'Seni Budaya', 'PJOK' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'PKWU' => 'Prakarya dan Kewirausahaan', 'BSUN' => 'Bahasa Sunda', 'GEO' => 'Geografi', 'SJR-PM' => 'Sejarah (Peminatan)', 'SOSI' => 'Sosiologi', 'EKO' => 'Ekonomi', 'BAR' => 'Bahasa Arab', 'BIO' => 'Biologi', 'FIS' => 'Fisika', 'KIM' => 'Kimia', 'MTK MINAT' => 'Matematika (Peminatan)', 'MTK(MINAT)' => 'Matematika (Peminatan)', 'MTK(PEMINATAN)' => 'Matematika (Peminatan)'];

    private const PREDIKAT = ['A' => 'Sangat baik', 'B' => 'Baik', 'C' => 'Cukup', 'D' => 'Perlu ditingkatkan'];

    private const IDENTITAS = [2 => 'nama', 3 => 'nis', 4 => 'nisn', 5 => 'tempat_lahir', 6 => 'tanggal_lahir', 7 => 'jenis_kelamin', 8 => 'agama', 9 => 'status_keluarga', 10 => 'anak_ke', 11 => 'alamat', 12 => 'telepon', 13 => 'sekolah_asal', 14 => 'diterima_kelas', 15 => 'diterima_tanggal', 16 => 'ayah', 17 => 'ibu', 18 => 'alamat_ortu', 19 => 'telepon_ortu', 20 => 'pekerjaan_ayah', 21 => 'pekerjaan_ibu', 22 => 'wali', 23 => 'alamat_wali', 24 => 'telepon_wali', 25 => 'pekerjaan_wali'];

    /** @return array{kelas: string, tingkat: int, jurusan: string, semester: int, tahun: string, tanggal: ?string, wali: string, mapel: string[], murid: array} */
    public static function baca(array $buku): array
    {
        $l = [];
        foreach ($buku as $nama => $isi) {
            $l[mb_strtoupper(trim((string) $nama))] = $isi;
        }
        if (! isset($l['DATA SISWA'], $l['SIKAP'], $l['RAPORT SIKAP'])) {
            throw new InvalidArgumentException('File ini bukan Excel rapor lama. Lembar "data siswa", "SIKAP", dan "RAPORT SIKAP" harus ada.');
        }
        $t = fn ($w, $r, $c) => ($x = trim((string) ($w[$r][$c] ?? ''))) === '-' ? '' : $x;
        $sk = $l['RAPORT SIKAP'];
        $kelas = NamaKelas::kenali($t($sk, 2, 8));
        $tahun = $t($sk, 4, 8);
        if (! $kelas || ! preg_match('/^20\d\d\/20\d\d$/', $tahun)) {
            throw new InvalidArgumentException('Kelas atau tahun pelajaran di lembar "RAPORT SIKAP" belum terisi.');
        }
        /* nomor urut di beberapa lembar tidak sama, jadi murid dicocokkan lewat NISN lalu nama */
        $baris = function ($w, $dari) use ($t) {
            $o = [];
            foreach ($w as $r => $x) {
                foreach ($r >= $dari ? [2, 3] : [] as $c) {
                    $i = mb_strtolower($t($w, $r, $c));
                    if ($i !== '' && $i !== '0') {
                        $o[$i] ??= $r;
                    }
                }
            }

            return $o;
        };
        $mapel = [];
        foreach (self::LEMBAR as $s => $nama) {
            if (isset($l[$s])) {
                $mapel[$nama] = [$l[$s], $baris($l[$s], 6)];
            }
        }
        $bs = $baris($l['SIKAP'], 5);
        $ek = $l['EKSDH'] ?? [];
        $be = $baris($ek, 6);
        $murid = [];
        foreach ($l['DATA SISWA'] as $r => $x) {
            if ($r < 5 || $t($l['DATA SISWA'], $r, 2) === '') {
                continue;
            }
            $o = [];
            foreach (self::IDENTITAS as $c => $k) {
                $o[$k] = $t($l['DATA SISWA'], $r, $c);
            }
            $cari = fn ($b) => $b[mb_strtolower($o['nisn'])] ?? $b[mb_strtolower($o['nama'])] ?? null;
            $m = ['nilai' => [], 'sikap' => ['sp' => '', 'so' => ''], 'eks' => [], 'absen' => null, 'catatan' => ''];
            foreach ($mapel as $nama => [$w, $b]) {
                if ($y = $cari($b)) {
                    $m['nilai'][$nama] = [self::angka($w[$y][4] ?? ''), self::angka($w[$y][7] ?? '')];
                }
            }
            if ($y = $cari($bs)) {
                $h = fn ($c) => preg_match('/^[ABCD]$/', $z = strtoupper($t($l['SIKAP'], $y, $c))) ? $z : '';
                $m['sikap'] = ['sp' => $h(4), 'so' => $h(6)];
            }
            if ($y = $cari($be)) {
                foreach ([4, 6, 8, 10] as $c) {
                    $p = self::PREDIKAT[strtoupper($t($ek, $y, $c))] ?? null;
                    if ($p && ($n = $t($ek, 3, $c)) !== '') {
                        $m['eks'][] = ['nama' => $n, 'pred' => $p, 'ket' => null];
                    }
                }
                $m['absen'] = array_map(fn ($c) => is_numeric($ek[$y][$c] ?? '') ? min(200, max(0, (int) $ek[$y][$c])) : 0, [14, 15, 16]);
                $m['catatan'] = $t($ek, $y, 17);
            }
            $murid[] = ['o' => self::identitas($o)] + $m;
        }
        if (! $murid) {
            throw new InvalidArgumentException('Daftar murid di lembar "data siswa" belum terisi.');
        }
        $tgl = preg_match('/\d{1,2}\s+[A-Za-z]+\s+\d{4}/', $t($sk, 22, 6), $c) ? ImporMurid::tanggal($c[0]) : ImporMurid::tanggal($t($sk, 22, 6));

        return ['kelas' => $kelas['nama'], 'tingkat' => $kelas['tingkat'], 'jurusan' => NamaKelas::jurusan($kelas['nama']), 'semester' => preg_match('/2|genap/i', substr($t($sk, 3, 8), 0, 7)) ? 2 : 1, 'tahun' => $tahun, 'tanggal' => $tgl, 'wali' => $t($sk, 28, 6), 'mapel' => array_keys($mapel), 'murid' => $murid];
    }

    private static function angka(mixed $v): ?float
    {
        $v = is_string($v) ? str_replace(',', '.', trim($v)) : $v;

        return is_numeric($v) && $v >= 0 && $v <= 100 ? floor($v * 10 + 0.5) / 10 : null;
    }

    private static function identitas(array $o): array
    {
        foreach (Murid::TANGGAL as $k) {
            $o[$k] = preg_match('/\d{1,2}\s+[A-Za-z]+\s+\d{4}/', $o[$k], $m) ? ImporMurid::tanggal($m[0]) : ImporMurid::tanggal($o[$k]);
        }
        $n = preg_replace('/\s+/u', '', $o['nisn']);
        $n = ctype_digit($n) && strlen($n) >= 8 ? str_pad($n, 10, '0', STR_PAD_LEFT) : $n;
        $o['nisn'] = preg_match('/^\d{10}$/', $n) ? $n : null;
        $o['jenis_kelamin'] = in_array($j = strtoupper(substr($o['jenis_kelamin'], 0, 1)), ['L', 'P'], true) ? $j : '';
        $o['agama'] = ImporMurid::agama($o['agama']) ?? '';
        foreach ($o as $k => $v) {
            $o[$k] = is_string($v) ? mb_substr($v, 0, Murid::panjang($k)) : $v;
        }

        return $o;
    }

    private static function cariKelas(array $r): ?Kelas
    {
        return Kelas::where('tahun_ajaran', $r['tahun'])->get()->first(fn ($k) => NamaKelas::kunci($k->nama) === NamaKelas::kunci($r['kelas']));
    }

    /** @return array{kelas: ?Kelas, galat: ?string, wali: ?Pengguna, kosong: string[]} */
    public static function periksa(array $r): array
    {
        $k = self::cariKelas($r);
        $galat = match (true) {
            $k && $k->kurikulum !== 'k13' => "Kelas {$r['kelas']} di {$r['tahun']} memakai Kurikulum Merdeka, sedangkan file ini format Kurikulum 2013. Ganti dulu kurikulum kelasnya.",
            $k && ! $k->draf($r['semester']) => "Rapor kelas {$r['kelas']} semester {$r['semester']} sudah diajukan atau dikunci.",
            default => null,
        };

        return ['kelas' => $k, 'galat' => $galat, 'wali' => $r['wali'] === '' ? null : Pengguna::where('aktif', true)->get()->first(fn ($p) => mb_strtolower($p->nama) === mb_strtolower($r['wali'])),
            'kosong' => array_values(array_filter($r['mapel'], fn ($m) => ! collect($r['murid'])->contains(fn ($x) => ($x['nilai'][$m][0] ?? null) !== null)))];
    }

    /** @return array{kelas: Kelas, murid: int, lewat: string[]} */
    public static function simpan(array $r): array
    {
        return DB::transaction(function () use ($r) {
            $p = self::periksa($r);
            if ($p['galat']) {
                throw new InvalidArgumentException($p['galat']);
            }
            $s = $r['semester'];
            $k = $p['kelas'] ?? SusunKelas::buat($r['tahun'], $r['kelas'], $r['tingkat'], 'k13', $r['jurusan']);
            $k->wali_id ?? $k->update(['wali_id' => $p['wali']?->id]);
            if ($r['tanggal']) {
                $k->status()->where('semester', $s)->update(['tanggal_rapor' => $r['tanggal']]);
            }
            $mapel = self::siapkanMapel($k, $r['mapel']);
            $lewat = [];
            $n = 0;
            foreach ($r['murid'] as $x) {
                if (is_string($a = self::anggota($k, $x['o'], $s))) {
                    $lewat[] = $a;

                    continue;
                }
                $n++;
                $l = Lembar::kelas($k, $s, [$a->id])->first();
                foreach ($x['nilai'] as $nama => [$akhir, $ket]) {
                    $m = $mapel[$nama];
                    $isi = array_filter(['akhir' => $akhir, 'keterampilan' => $ket], fn ($v, $j) => $v !== null && $l->hasilRincian($m)[$j] === null, ARRAY_FILTER_USE_BOTH);
                    $isi && Nilai::updateOrCreate(['anggota_id' => $a->id, 'mapel_id' => $m->id, 'semester' => $s], $isi + ['diubah_oleh' => Auth::id()]);
                }
                $rapor = Rapor::firstOrNew(['anggota_id' => $a->id, 'semester' => $s]);
                $sikap = array_filter($x['sikap']);
                $rapor->fill(($sikap ? ['sikap' => array_merge(['sp' => null, 'so' => null, 'spT' => null, 'soT' => null], $rapor->sikap ?? [], $sikap)] : []) + ($x['eks'] ? ['ekstrakurikuler' => $x['eks']] : []) + ($x['catatan'] !== '' ? ['catatan' => $x['catatan']] : []) + ($x['absen'] ? array_combine(['sakit', 'izin', 'alpa'], $x['absen']) : []) + ['diubah_oleh' => Auth::id()])->save();
            }
            Catat::tulis("Mengimpor Excel rapor lama $k->nama semester $s tahun ajaran $k->tahun_ajaran: $n murid", $k);

            return ['kelas' => $k, 'murid' => $n, 'lewat' => $lewat];
        });
    }

    /** @return array<string, Mapel> */
    private static function siapkanMapel(Kelas $k, array $nama): array
    {
        $hasil = [];
        foreach ($nama as $n) {
            $m = $k->mapel()->where('nama', $n)->first();
            if (! $m && $n === 'Bahasa Sunda' && ($m = $k->mapel()->where('nama', 'Muatan Lokal')->first()) && ! Nilai::where('mapel_id', $m->id)->exists()) {
                $m->update(['nama' => $n]);
            } elseif (! $m || $m->nama !== $n) {
                $m = SusunKelas::tambahMapel($k, $n, $n === 'Bahasa Sunda' ? 'B' : SusunKelas::kelompokBawaan($k, $n)[0]);
            }
            $hasil[$n] = $m;
        }

        return $hasil;
    }

    private static function anggota(Kelas $k, array $o, int $s): AnggotaKelas|string
    {
        $m = $o['nisn'] ? Murid::where('nisn', $o['nisn'])->first() : null;
        if ($m && ! ImporMurid::miripNama($m->nama, $o['nama'])) {
            return "{$o['nama']}: NISN {$o['nisn']} sudah dipakai $m->nama";
        }
        $m ??= $k->anggota()->whereHas('murid', fn ($q) => $q->where('nama', $o['nama'])->when($o['nisn'], fn ($q) => $q->whereNull('nisn')))->first()?->murid;
        $isi = array_filter($o, fn ($v) => $v !== null && $v !== '');
        $m ? $m->update($isi) : $m = Murid::create($isi);
        $lain = AnggotaKelas::where('murid_id', $m->id)->pada($s)->where('kelas_id', '!=', $k->id)->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran', $k->tahun_ajaran))->with('kelas')->first();
        if ($lain) {
            return "{$o['nama']}: sudah terdaftar di kelas {$lain->kelas->nama}";
        }
        $a = AnggotaKelas::firstOrNew(['kelas_id' => $k->id, 'murid_id' => $m->id]);
        $a->exists && $a->dari_semester <= $s && $a->sampai_semester >= $s ?: $a->fill($a->exists ? ['dari_semester' => min($a->dari_semester, $s), 'sampai_semester' => max($a->sampai_semester, $s)] : ['dari_semester' => 1, 'sampai_semester' => 2])->save();

        return $a;
    }
}
