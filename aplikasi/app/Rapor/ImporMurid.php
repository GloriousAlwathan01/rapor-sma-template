<?php

namespace App\Rapor;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Murid;
use App\Rapor\Excel\Daftar;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Dua langkah: rencana() memeriksa seluruh baris tanpa menyimpan apa pun, lalu jalankan() menyimpannya sekaligus.
 * Kalau ada yang gagal di tengah jalan, tidak ada baris yang tersimpan.
 */
final class ImporMurid
{
    /**
     * @return array{kelas: array, tanpa: array, tolak: string[], periksa: string[], kolom: string[], baru: int, ubah: int}
     */
    public static function rencana(array $buku, string $tahun, ?Kelas $hanya = null): array
    {
        $daftar = Daftar::ambil($buku, Daftar::MURID, 2);
        if (! $daftar['baris']) {
            throw new InvalidArgumentException('Kolom nama tidak ditemukan. Pastikan ada judul kolom "Nama" dan minimal satu kolom lain, misalnya NISN atau Kelas.');
        }
        $tolak = $periksa = $kel = $lihat = [];
        $kelas = Kelas::where('tahun_ajaran', $tahun)->get()->keyBy(fn ($k) => NamaKelas::kunci($k->nama));
        /* murid yang masih aktif di tahun ajaran ini */
        $aktif = AnggotaKelas::whereIn('kelas_id', $kelas->pluck('id'))->where('sampai_semester', 2)->with('murid')->get();
        $kelasMurid = $aktif->pluck('kelas_id', 'murid_id');
        $perNama = $aktif->groupBy(fn ($a) => $a->kelas_id.'|'.mb_strtolower($a->murid->nama));
        $nisn = collect($daftar['baris'])->map(fn ($b) => self::nisn($b['isi']))->filter()->unique()->values();
        $perNisn = $nisn->chunk(500)->flatMap(fn ($n) => Murid::whereIn('nisn', $n)->get())->keyBy('nisn');
        foreach ($daftar['baris'] as ['di' => $di, 'lembar' => $lembar, 'isi' => $o]) {
            if (! isset($o['nama']) || ! preg_match('/\pL/u', (string) $o['nama'])) {
                if (isset($o['nisn']) || isset($o['nis']) || isset($o['nisnis'])) {
                    $tolak[] = "$di: nama kosong";
                }

                continue;
            }
            $catatan = [];
            $x = self::rapikan($o, $catatan);
            $k = NamaKelas::kenali($o['kelas'] ?? '') ?? (isset($o['kelas']) ? null : NamaKelas::kenali($lembar));
            $kunci = $k['kunci'] ?? mb_strtoupper(trim((string) ($o['kelas'] ?? '')));
            if ($hanya) {
                if (isset($o['kelas']) && $kunci !== NamaKelas::kunci($hanya->nama)) {
                    $tolak[] = "$di: {$x['nama']} tertulis di kelas \"{$o['kelas']}\", bukan $hanya->nama";

                    continue;
                }
                $kunci = NamaKelas::kunci($hanya->nama);
            }
            $tuju = $kelas[$kunci] ?? null;
            if ($kunci !== '' && ! $k && ! $tuju) {
                $tolak[] = "$di: kelas \"{$o['kelas']}\" tidak dikenali. Awali dengan X, XI, atau XII";

                continue;
            }
            $tanda = $x['nisn'] ?? $kunci.'|'.mb_strtolower($x['nama']);
            if (isset($lihat[$tanda])) {
                $tolak[] = "$di: {$x['nama']} tertulis dua kali, sama dengan {$lihat[$tanda]}";

                continue;
            }
            $lihat[$tanda] = mb_strtolower(mb_substr($di, 0, 1)).mb_substr($di, 1);
            $g = $x['nisn'] !== null ? ($perNisn[$x['nisn']] ?? null) : null;
            if ($g && ! self::miripNama($g->nama, $x['nama'])) {
                $tolak[] = "$di: NISN {$x['nisn']} sudah dipakai $g->nama, tapi di file tertulis {$x['nama']}";

                continue;
            }
            if (! $g && $tuju) {
                $g = ($perNama[$tuju->id.'|'.mb_strtolower($x['nama'])] ?? collect())->map->murid->first(fn ($m) => ! $m->nisn || ! $x['nisn'] || $m->nisn === $x['nisn']);
            }
            if ($g && $kunci !== '' && isset($kelasMurid[$g->id]) && $kelasMurid[$g->id] !== $tuju?->id) {
                $tolak[] = "$di: {$x['nama']} sudah ada di kelas ".$kelas->firstWhere('id', $kelasMurid[$g->id])->nama.'. Pakai Pindah kelas kalau memang pindah';

                continue;
            }
            if ($tuju && ! ($g && isset($kelasMurid[$g->id])) && ! $tuju->draf(1) && ! $tuju->draf(2)) {
                $tolak[] = "$di: rapor kelas $tuju->nama sudah diajukan atau dikunci, jadi {$x['nama']} tidak bisa ditambahkan";

                continue;
            }
            foreach ($catatan as $c) {
                $periksa[] = "$di: {$x['nama']}, $c";
            }
            $kel[$kunci] ??= ['nama' => $tuju->nama ?? $k['nama'] ?? '', 'tingkat' => $tuju->tingkat ?? $k['tingkat'] ?? 0, 'id' => $tuju?->id, 'isi' => []];
            $kel[$kunci]['isi'][] = ['data' => $x, 'murid' => $g?->id, 'di' => $di];
        }
        $tanpa = $kel['']['isi'] ?? [];
        unset($kel['']);
        uasort($kel, fn ($a, $b) => $a['tingkat'] <=> $b['tingkat'] ?: strnatcasecmp($a['nama'], $b['nama']));
        $semua = array_merge($tanpa, ...array_column($kel, 'isi'));
        $ubah = count(array_filter($semua, fn ($x) => $x['murid']));

        return ['kelas' => array_values($kel), 'tanpa' => $tanpa, 'tolak' => $tolak, 'periksa' => $periksa, 'kolom' => $daftar['kolom'], 'baru' => count($semua) - $ubah, 'ubah' => $ubah];
    }

    /** @return array{baru: int, ubah: int, kelas: int, lewat: int} */
    public static function jalankan(array $buku, string $tahun, string $kurikulum, ?Kelas $untukTanpa = null, ?Kelas $hanya = null): array
    {
        return DB::transaction(function () use ($buku, $tahun, $kurikulum, $untukTanpa, $hanya) {
            $r = self::rencana($buku, $tahun, $hanya);
            $hasil = ['baru' => 0, 'ubah' => 0, 'kelas' => 0, 'lewat' => 0];
            foreach ($r['kelas'] as $k) {
                $kelas = $k['id'] ? Kelas::find($k['id']) : SusunKelas::buat($tahun, $k['nama'], $k['tingkat'], $kurikulum);
                $hasil['kelas'] += $k['id'] ? 0 : 1;
                self::isiKelas($kelas, $k['isi'], $hasil);
            }
            if ($r['tanpa']) {
                $untukTanpa ? self::isiKelas($untukTanpa, $r['tanpa'], $hasil) : $hasil['lewat'] = count($r['tanpa']);
            }
            Catat::tulis("Mengimpor murid tahun ajaran $tahun dari Excel: {$hasil['baru']} baru, {$hasil['ubah']} diperbarui, {$hasil['kelas']} kelas dibuat");

            return $hasil;
        });
    }

    private static function isiKelas(Kelas $k, array $isi, array &$hasil): void
    {
        foreach ($isi as ['data' => $x, 'murid' => $id]) {
            $m = $id ? Murid::find($id) : null;
            $m ??= AnggotaKelas::where('kelas_id', $k->id)->whereHas('murid', fn ($q) => $q->whereNull('nisn')->where('nama', $x['nama']))->first()?->murid;
            if ($m) {
                /* sel kosong di Excel tidak menghapus data yang sudah ada */
                $m->update(array_filter($x, fn ($v) => $v !== null && $v !== ''));
                $hasil['ubah']++;
            } else {
                $m = Murid::create($x);
                $hasil['baru']++;
            }
            $aktif = AnggotaKelas::where('murid_id', $m->id)->where('sampai_semester', 2)->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran', $k->tahun_ajaran))->exists();
            if (! $aktif) {
                $a = AnggotaKelas::firstOrNew(['kelas_id' => $k->id, 'murid_id' => $m->id]);
                $a->fill(['dari_semester' => $a->exists ? $a->dari_semester : ($k->draf(1) ? 1 : 2), 'sampai_semester' => 2])->save();
            }
        }
    }

    private static function nisn(array $o): ?string
    {
        $v = $o['nisn'] ?? (isset($o['nisnis']) ? trim(explode('/', (string) $o['nisnis'])[1] ?? '') : '');
        $v = is_int($v) ? str_pad((string) $v, 10, '0', STR_PAD_LEFT) : preg_replace('/\s+/u', '', (string) $v);

        return preg_match('/^\d{10}$/', $v) ? $v : null;
    }

    private static function rapikan(array $o, array &$catatan): array
    {
        $x = [];
        foreach (array_keys(Murid::IDENTITAS) as $k) {
            $x[$k] = trim(preg_replace('/\s+/u', ' ', (string) ($o[$k] ?? '')));
        }
        if (isset($o['nisnis'])) {
            $x['nis'] = $x['nis'] ?: trim(explode('/', (string) $o['nisnis'])[0]);
            $x['nisn'] = $x['nisn'] ?: trim(explode('/', (string) $o['nisnis'])[1] ?? '');
        }
        $tulis = $x['nisn'];
        $x['nisn'] = self::nisn($o);
        if ($x['nisn'] === null && $tulis !== '') {
            $catatan[] = "NISN \"$tulis\" bukan 10 angka, dikosongkan";
        }
        foreach (['telepon', 'telepon_ortu', 'telepon_wali'] as $k) {
            if (is_int($o[$k] ?? null) && str_starts_with((string) $o[$k], '8')) {
                $x[$k] = '0'.$o[$k];
            }
        }
        if (isset($o['ttl'])) {
            if (preg_match('/^(.*?)[,\/]\s*(\d.*)$/u', (string) $o['ttl'], $m)) {
                $x['tempat_lahir'] = $x['tempat_lahir'] ?: trim($m[1]);
                $x['tanggal_lahir'] = $x['tanggal_lahir'] ?: trim($m[2]);
            } else {
                $x['tempat_lahir'] = $x['tempat_lahir'] ?: trim((string) $o['ttl']);
            }
        }
        foreach (Murid::TANGGAL as $k) {
            $d = $x[$k] === '' ? null : self::tanggal($x[$k]);
            if ($x[$k] !== '' && ! $d) {
                $catatan[] = strtolower(Murid::IDENTITAS[$k])." \"{$x[$k]}\" tidak terbaca, dikosongkan";
            }
            $x[$k] = $d;
        }
        $jk = strtoupper(substr($x['jenis_kelamin'], 0, 1));
        $x['jenis_kelamin'] = in_array($jk, ['L', 'P'], true) ? $jk : '';
        if ($x['agama'] !== '' && ! ($a = self::agama($x['agama']))) {
            $catatan[] = "agama \"{$x['agama']}\" tidak dikenali, dikosongkan";
        }
        $x['agama'] = $a ?? '';
        foreach ($x as $k => $v) {
            if (is_string($v) && mb_strlen($v) > Murid::panjang($k)) {
                $catatan[] = strtolower(Murid::IDENTITAS[$k]).' terlalu panjang, dipotong';
                $x[$k] = mb_substr($v, 0, Murid::panjang($k));
            }
        }

        return $x;
    }

    public static function agama(string $v): ?string
    {
        $v = mb_strtolower(trim($v));
        $lain = ['konghucu' => 'Khonghucu', 'protestan' => 'Kristen', 'kristen protestan' => 'Kristen', 'budha' => 'Buddha'];
        foreach (Acuan::ambil('agama') as $a) {
            if ($v !== '' && (mb_strtolower($a) === $v || str_starts_with($v, mb_strtolower($a)) || (strlen($v) > 3 && str_starts_with(mb_strtolower($a), $v)))) {
                return $lain[$v] ?? $a;
            }
        }

        return $lain[$v] ?? null;
    }

    /** Menerima 2010-05-21, 21/05/2010, 21-5-2010, dan 21 Mei 2010. */
    public static function tanggal(string $v): ?string
    {
        $bulan = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7, 'agu' => 8, 'ags' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12];
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $v, $m)) {
            [$y, $b, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})\s*[/.-]\s*(\d{1,2})\s*[/.-]\s*(\d{4})$#', $v, $m)) {
            [$y, $b, $d] = [(int) $m[3], (int) $m[2], (int) $m[1]];
        } elseif (preg_match('/^(\d{1,2})[\s-]+([a-z]+)\.?[\s-]+(\d{4})$/i', $v, $m)) {
            [$y, $b, $d] = [(int) $m[3], $bulan[strtolower(substr($m[2], 0, 3))] ?? 0, (int) $m[1]];
        } else {
            return null;
        }

        return checkdate($b, $d, $y) && $y >= 1950 && $y <= now()->year ? sprintf('%04d-%02d-%02d', $y, $b, $d) : null;
    }

    /** Ejaan sedikit berbeda masih dianggap orang yang sama, nama yang jauh berbeda tidak. */
    public static function miripNama(string $a, string $b): bool
    {
        $r = fn ($x) => preg_replace('/[^a-z]/', '', mb_strtolower($x));
        [$a, $b] = [$r($a), $r($b)];
        similar_text($a, $b, $persen);

        return $persen >= 60 || ($a !== '' && $b !== '' && (str_starts_with($a, $b) || str_starts_with($b, $a)));
    }
}
