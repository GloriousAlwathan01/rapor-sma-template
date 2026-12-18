<?php

namespace App\Rapor;

/**
 * Mesin nilai rapor. Hasilnya wajib sama dengan prototipe (tests/Unit/ParitasTest.php).
 * $ujian berisi ujian tambahan untuk mapel ini: [['dihitung' => bool, 'bobot' => int, 'angka' => ?float], ...]
 */
final class Hitung
{
    public function __construct(private readonly Aturan $aturan) {}

    /** @param array<int|string, float|int|null> $tp */
    public function nilaiAkhir(array $tp, ?float $pts, ?float $pas, array $ujian = [], ?array $absen = null): ?int
    {
        $h = $this->aturan->merdeka;

        return $this->gabung([[self::rerata($tp), $h['tp']], [$pts, $h['sts']], [$pas, $h['sas']]], $ujian, $absen);
    }

    /** @param array<int, float|int|null> $harian */
    public function pengetahuan(array $harian, ?float $pts, ?float $pas, array $ujian = [], ?array $absen = null): ?int
    {
        $h = $this->aturan->pengetahuan;

        return $this->gabung([[self::rerata($harian), $h['ph']], [$pts, $h['pts']], [$pas, $h['pas']]], $ujian, $absen);
    }

    /** @param array<int, float|int|null> $isi praktik, produk, dan proyek */
    public function keterampilan(array $isi): ?int
    {
        $r = self::rerata($isi);

        return $r === null ? null : self::bulat($r);
    }

    /** 100 dikurangi potongan per hari. Null bila kehadiran belum diisi. */
    public function kehadiran(?array $absen): ?float
    {
        if ($absen === null || array_filter($absen, fn ($x) => $x !== null && $x !== '') === []) {
            return null;
        }
        $h = $this->aturan->hadir;

        return max(0, 100 - array_sum(array_map(fn ($x) => (int) ($absen[$x] ?? 0) * $h[$x], ['s', 'i', 'a'])));
    }

    public function predikat(?float $n): string
    {
        $b = $this->aturan->kurtilas;

        return match (true) {
            $n === null => '', $n >= $b['a'] => 'A', $n >= $b['bp'] => 'B+', $n >= $b['b'] => 'B', $n >= $b['kkm'] => 'C', default => 'D',
        };
    }

    /** Nilai tambahan hanya ikut bila nilai pokoknya sudah ada. Bobot adalah perbandingan. */
    private function gabung(array $pokok, array $ujian, ?array $absen): ?int
    {
        $x = [];
        foreach ($pokok as [$n, $j]) {
            if ($j['p'] && $n !== null) {
                $x[] = [$n, $j['b']];
            }
        }
        if ($x === []) {
            return null;
        }
        foreach ($ujian as $u) {
            if ($u['dihitung'] && $u['angka'] !== null) {
                $x[] = [$u['angka'], $u['bobot']];
            }
        }
        if ($this->aturan->hadir['p'] && ($h = $this->kehadiran($absen)) !== null) {
            $x[] = [$h, $this->aturan->hadir['b']];
        }
        $bobot = array_sum(array_column($x, 1));
        $jumlah = 0;
        foreach ($x as [$n, $b]) {
            $jumlah += $n * ($bobot ? $b : 1);
        }

        return self::bulat($jumlah / ($bobot ?: count($x)));
    }

    private static function rerata(array $v): ?float
    {
        $v = array_values(array_filter($v, fn ($x) => $x !== null && $x !== ''));

        return $v === [] ? null : array_sum($v) / count($v);
    }

    /** Pembulatan setengah ke atas, sama dengan Math.round di browser. */
    private static function bulat(float $n): int
    {
        return (int) floor($n + 0.5);
    }
}
