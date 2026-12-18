<?php

namespace App\Rapor;

/** Nama mapel pendek untuk judul kolom leger, sama dengan versi demo. */
final class Singkat
{
    private const DAFTAR = ['Pendidikan Pancasila dan Kewarganegaraan' => 'PPKn', 'Matematika (Wajib)' => 'MTK W', 'Matematika (Peminatan)' => 'MTK P', 'Sejarah Indonesia' => 'Sej Ind', 'Sejarah (Peminatan)' => 'Sej P', 'Seni Budaya' => 'Seni', 'Bahasa Sunda' => 'B. Sun', 'Bahasa Arab' => 'B. Arab', 'Pendidikan Agama dan Budi Pekerti' => 'PABP', 'Pendidikan Pancasila' => 'PPKn', 'Bahasa Indonesia' => 'B. Indo', 'Bahasa Inggris' => 'B. Ing', 'Matematika' => 'Mat', 'Matematika Tingkat Lanjut' => 'Mat TL', 'Ilmu Pengetahuan Alam (Fisika, Kimia, Biologi)' => 'IPA', 'Ilmu Pengetahuan Sosial (Sosiologi, Ekonomi, Sejarah, Geografi)' => 'IPS', 'Pendidikan Jasmani, Olahraga, dan Kesehatan' => 'PJOK', 'Informatika' => 'Infor', 'Seni, Budaya, dan Prakarya' => 'Seni', 'Seni dan Budaya' => 'Seni', 'Prakarya dan Kewirausahaan' => 'PKWU', 'Koding dan Kecerdasan Artifisial' => 'KKA', 'Muatan Lokal' => 'Mulok', 'Antropologi' => 'Antro', 'Sosiologi' => 'Sosio'];

    public static function mapel(string $n): string
    {
        return self::DAFTAR[$n] ?? mb_substr(preg_replace('/^Bahasa /', 'B. ', str_replace('Tingkat Lanjut', 'TL', $n)), 0, 11);
    }
}
