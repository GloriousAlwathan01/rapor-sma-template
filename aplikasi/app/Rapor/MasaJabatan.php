<?php

namespace App\Rapor;

/** Kepala sekolah yang menjabat pada tanggal rapor. Rapor lama yang telat dicetak tetap memakai nama lama. */
final class MasaJabatan
{
    /** @param iterable<array{nama: string, nip: string, mulai: ?string}> $daftar */
    public static function pada(iterable $daftar, string $tahunAjaran, int $semester, ?string $tanggal): ?array
    {
        $awal = (int) substr($tahunAjaran, 0, 4);
        $akhir = $semester === 1 ? "$awal-12-31" : ($awal + 1).'-07-31';
        $tanggal = $tanggal && $tanggal < $akhir ? $tanggal : $akhir;
        $l = [...$daftar];
        usort($l, fn ($a, $b) => strcmp((string) $b['mulai'], (string) $a['mulai']));
        foreach ($l as $x) {
            if ((string) $x['mulai'] <= $tanggal) {
                return $x;
            }
        }

        return end($l) ?: null;
    }
}
