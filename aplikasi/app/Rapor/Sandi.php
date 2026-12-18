<?php

namespace App\Rapor;

use Illuminate\Validation\Rules\Password;

final class Sandi
{
    /** Sandi awal yang mudah disalin: tanpa huruf yang mirip angka. */
    public static function acak(): string
    {
        $h = 'abcdefghjkmnpqrstuvwxyz23456789';
        $s = '';
        for ($i = 0; $i < 12; $i++) {
            $s .= ($i && $i % 4 === 0 ? '-' : '').$h[random_int(0, strlen($h) - 1)];
        }

        return $s;
    }

    public static function aturan(string $namaPengguna): array
    {
        return ['required', 'string', 'max:72', 'confirmed', Password::min(8), function ($a, $v, $gagal) use ($namaPengguna) {
            if (mb_strtolower($v) === mb_strtolower($namaPengguna) || count(array_unique(mb_str_split($v))) < 4) {
                $gagal('Kata sandi ini terlalu mudah ditebak.');
            }
        }];
    }

    public const PESAN = ['required' => 'Bagian ini wajib diisi.', 'confirmed' => 'Kedua kata sandi belum sama.', 'sandi.min' => 'Kata sandi minimal 8 karakter.', 'max' => 'Isian ini terlalu panjang.'];
}
