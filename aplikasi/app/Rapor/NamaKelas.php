<?php

namespace App\Rapor;

/** "Kelas 10 A", "X.A", dan "x-a" dianggap kelas yang sama. */
final class NamaKelas
{
    public const ROMAWI = [10 => 'X', 11 => 'XI', 12 => 'XII'];

    /** @return array{nama: string, tingkat: int, kunci: string}|null */
    public static function kenali(mixed $v): ?array
    {
        $t = trim(preg_replace('/^kelas\s*/i', '', trim((string) $v)));
        if (! preg_match('/^(12|11|10)(?!\d)/', $t, $m) && ! preg_match('/^(XII(?!P[AS])|XI|X)/i', $t, $m)) {
            return null;
        }
        $tingkat = ['XII' => 12, 'XI' => 11, 'X' => 10][strtoupper($m[1])] ?? (int) $m[1];

        return ['nama' => $t, 'tingkat' => $tingkat, 'kunci' => $tingkat.preg_replace('/[^A-Z0-9]/', '', strtoupper(substr($t, strlen($m[1]))))];
    }

    public static function kunci(mixed $v): string
    {
        return self::kenali($v)['kunci'] ?? mb_strtoupper(trim((string) $v));
    }

    public static function naik(string $nama, int $tingkat): string
    {
        $k = self::kenali($nama);
        if (! $k || $tingkat >= 12) {
            return $nama;
        }

        return preg_match('/^\d/', $k['nama']) ? ($tingkat + 1).substr($k['nama'], 2) : self::ROMAWI[$tingkat + 1].substr($k['nama'], strlen(self::ROMAWI[$tingkat]));
    }

    public static function jurusan(string $nama, string $lain = 'IPS'): string
    {
        return preg_match('/IPA/i', $nama) ? 'IPA' : (preg_match('/IPS/i', $nama) ? 'IPS' : $lain);
    }

    public static function tahunSekarang(): string
    {
        $y = now()->month >= 7 ? now()->year : now()->year - 1;

        return $y.'/'.($y + 1);
    }

    public static function tahunBerikutnya(string $t): string
    {
        $y = (int) substr($t, 0, 4) + 1;

        return $y.'/'.($y + 1);
    }
}
