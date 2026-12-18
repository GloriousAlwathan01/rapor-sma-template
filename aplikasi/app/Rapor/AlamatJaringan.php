<?php

namespace App\Rapor;

/** Alamat yang bisa dibuka guru lain lewat WiFi sekolah, untuk paket Windows. */
final class AlamatJaringan
{
    /** @return string[] contoh http://192.168.1.7 */
    public static function daftar(int $port): array
    {
        $ip = array_filter(gethostbynamel(gethostname()) ?: [], fn ($x) => preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $x));
        usort($ip, fn ($a, $b) => (int) str_starts_with($b, '192.168.') <=> (int) str_starts_with($a, '192.168.'));

        return array_values(array_map(fn ($x) => 'http://'.$x.(in_array($port, [80, 0], true) ? '' : ":$port"), array_unique($ip)));
    }
}
