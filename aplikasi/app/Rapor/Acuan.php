<?php

namespace App\Rapor;

/** Daftar mapel dan kalimat bawaan, diekspor dari prototipe lewat alat/ekspor-acuan.mjs. */
final class Acuan
{
    private static ?array $isi = null;

    public static function ambil(string $kunci): array
    {
        self::$isi ??= json_decode(file_get_contents(dirname(__DIR__, 2).'/resources/data/rapor.json'), true, flags: JSON_THROW_ON_ERROR);

        return self::$isi[$kunci];
    }

    /** @return string[] */
    public static function tujuanPembelajaran(string $mapel, int $tingkat, int $semester): array
    {
        return array_values(array_filter(explode('|', self::ambil('bank')[$mapel]["$tingkat-$semester"] ?? '')));
    }
}
