<?php

namespace App\Rapor;

/** Batas nilai dan jenis nilai yang dihitung. Aturan Kurikulum Merdeka dan Kurtilas terpisah. */
final class Aturan
{
    private function __construct(
        public readonly array $batas,
        public readonly array $kurtilas,
        public readonly array $merdeka,
        public readonly array $pengetahuan,
        public readonly array $hadir,
        public readonly array $lain,
    ) {}

    public static function bawaan(): array
    {
        return [
            'batas' => ['sb' => 90, 'baik' => 80, 'kktp' => 75, 'intensif' => 60],
            'kurtilas' => ['kkm' => 75, 'b' => 80, 'bp' => 86, 'a' => 90, 'cara' => 'rinci'],
            'merdeka' => ['tp' => ['p' => true, 'b' => 60], 'sts' => ['p' => true, 'b' => 20], 'sas' => ['p' => true, 'b' => 40]],
            'pengetahuan' => ['ph' => ['p' => true, 'b' => 50], 'pts' => ['p' => true, 'b' => 25], 'pas' => ['p' => true, 'b' => 25]],
            'hadir' => ['p' => false, 'b' => 10, 's' => 0, 'i' => 1, 'a' => 5],
            'lain' => ['wali_isi' => true, 'kertas' => 'a4', 'ekstrakurikuler' => []],
        ];
    }

    public static function dari(array $isi = []): self
    {
        $a = self::bawaan();
        foreach ($a as $k => $v) {
            $a[$k] = $k === 'lain' ? array_merge($v, $isi[$k] ?? []) : array_replace_recursive($v, $isi[$k] ?? []);
        }

        return new self(...$a);
    }

    public function keArray(): array
    {
        return get_object_vars($this);
    }
}
