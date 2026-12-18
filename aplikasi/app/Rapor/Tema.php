<?php

namespace App\Rapor;

/**
 * Warna tampilan dari satu warna pilihan sekolah. Turunannya dihitung di OKLCH dengan kontras minimal 4,5:1, sama dengan tema() di versi demo.
 * Disimpan di sekolah.tampilan: warna per peran (admin, wali, mapel, masuk), foto dan teks halaman masuk.
 */
final class Tema
{
    public const BAWAAN = '#007a3d';

    public const PERAN = ['admin' => 'Admin', 'wali' => 'Wali kelas', 'mapel' => 'Guru mapel', 'masuk' => 'Halaman masuk'];

    public const SIAP = ['#007a3d' => 'Hijau', '#0f5fb8' => 'Biru', '#123a7a' => 'Biru tua', '#0b7a86' => 'Toska', '#b3202e' => 'Merah', '#7a1f3d' => 'Marun', '#c25a00' => 'Oranye', '#a87900' => 'Emas', '#6a35a8' => 'Ungu', '#3d4a57' => 'Abu-abu'];

    /** Variabel gaya.css dan asalnya di tema(). */
    public const PETA = ['bg' => 'bg', 'kartu' => 'kartu', 'ink' => 'ink', 'redup' => 'redup', 'garis' => 'garis', 'halus' => 'halus', 'hijau' => 'hijau', 'di' => 'di', 'merah' => 'merah', 'merahB' => 'merahB', 'emasB' => 'emasB', 'emasT' => 'emasT',
        'sisi1' => 's1', 'sisi2' => 's2', 'sisiA1' => 'a1', 'sisiA2' => 'a2', 'muka1' => 'l3', 'muka2' => 'l2', 'muka3' => 'l4', 'wajahB' => 'glow', 'wajahT' => 'malam'];

    private static array $simpan = [];

    /** Isian tampilan yang dirapikan, dengan nilai bawaan untuk yang kosong. */
    public static function rapikan(?array $t): array
    {
        $t ??= [];
        $w = [];
        foreach (array_keys(self::PERAN) as $p) {
            $x = strtolower((string) ($t['warna'][$p] ?? ''));
            $w[$p] = preg_match('/^#[0-9a-f]{6}$/', $x) ? $x : self::BAWAAN;
        }

        return ['warna' => $w, 'foto' => Foto::aman($t['foto'] ?? null), 'posisi' => in_array($t['posisi'] ?? '', ['center', 'top', 'bottom', 'left', 'right'], true) ? $t['posisi'] : 'center',
            'judul' => mb_substr(trim((string) ($t['judul'] ?? '')), 0, 60), 'kalimat' => mb_substr(trim((string) ($t['kalimat'] ?? '')), 0, 120)];
    }

    /** Gaya untuk satu peran. Kosong untuk hijau bawaan. */
    public static function gaya(string $warna, string $pilih = ':root'): string
    {
        $v = self::tema($warna);
        if ($v === null) {
            return '';
        }
        $isi = [];
        foreach (self::PETA as $ke => $dari) {
            if (isset($v[$dari])) {
                $isi[] = "--$ke:$v[$dari]";
            }
        }

        return "$pilih{".implode(';', $isi).'}';
    }

    /** @return array<string, string>|null null berarti warna bawaan */
    public static function tema(string $warna): ?array
    {
        $warna = strtolower($warna);
        if ($warna === self::BAWAAN) {
            return null;
        }
        if (isset(self::$simpan[$warna])) {
            return self::$simpan[$warna];
        }
        $o = self::oklch($warna);
        $abu = $o['C'] < .03;
        $H = $o['H'];
        $C = $abu ? $o['C'] : min(.17, max(.07, $o['C']));
        $w = fn ($L, $k = 1) => self::hexDari($L, $C * $k, $H);
        $d = fn ($a, $b) => "light-dark($a,$b)";
        $bg = $w(.972, .06);
        $kartu = '#ffffff';
        $halus = $w(.95, .16);
        $bgG = $w(.185, .14);
        $kartuG = $w(.24, .16);
        $halusG = $w(.295, .24);
        $utama = self::terbaca(min(.56, max(.3, $o['L'])), $C, $H, [$bg, $kartu, $halus], -1);
        $utamaG = self::terbaca(.8, $C * .8, $H, [$bgG, $kartuG, $halusG], 1);
        $Lu = self::oklch($utama)['L'];
        $atasPutih = fn ($L, $k = 1) => self::terbaca($L, $C * $k, $H, ['#ffffff'], -1);
        $v = ['bg' => $d($bg, $bgG), 'kartu' => $d($kartu, $kartuG), 'ink' => $d($w(.25, .25), $w(.95, .08)), 'redup' => $d(self::terbaca(.48, $C * .2, $H, [$bg, $halus], -1), self::terbaca(.76, $C * .15, $H, [$kartuG, $halusG], 1)),
            'garis' => $d($w(.9, .12), $w(.36, .2)), 'halus' => $d($halus, $halusG), 'hijau' => $d($utama, $utamaG), 'di' => $d('#ffffff', $w(.2, .4)), 'tua' => $w(.3, .7), 'putihAtas' => $utama,
            'malam' => $w(.22, .5), 'glow' => $w(.84, .75), 'terang' => $w(.68), 'l1' => $w(.4), 'l2' => $w(.52), 'l3' => $w(.42), 'l4' => $w(.33, .8), 's1' => $w(.29, .7), 's2' => $w(.22, .5),
            'a1' => $atasPutih(min(.52, $Lu + .02)), 'a2' => $atasPutih(.38), 'n1' => $atasPutih($Lu + .03), 'n2' => $atasPutih($Lu - .04), 'c1' => $atasPutih(.4), 'c2' => $atasPutih(.54), 'c3' => $atasPutih(.3, .7), 'c4' => $atasPutih(.44, .8), 'c5' => $atasPutih(.45), 'c6' => $atasPutih(.55)];
        $v['tiang'] = $v['c2'];
        /* tanda bahaya dan peringatan digeser bila mirip dengan warna pilihan */
        if (! $abu && self::jarak($H, 22) < 30) {
            $v += ['merah' => $d('#7a2fa6', '#d9a6f5'), 'merahB' => $d('#f5ebfb', '#33194a'), 'g-x' => $d('#7a2fa6', '#b678dd'), 'b1' => '#54207a', 'b2' => '#8a3fb8', 'bahaya' => $d('#7a2fa6', '#d9a6f5')];
        }
        if (! $abu && self::jarak($H, 78) < 26) {
            $v += ['emas' => $d('#1d5fa8', '#8fc3ff'), 'emasB' => $d('#e6f0fb', '#14304d'), 'emasT' => $d('#174b85', '#b3d6ff'), 'g-c' => $d('#2f7fd1', '#5aa5ee'), 'e1' => '#174b85', 'e2' => '#2569b3'];
        }

        return self::$simpan[$warna] = $v;
    }

    private static function keLinear(float $v): float
    {
        return $v <= .04045 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4;
    }

    private static function keSrgb(float $v): float
    {
        return $v <= .0031308 ? $v * 12.92 : 1.055 * $v ** (1 / 2.4) - .055;
    }

    /** Akar pangkat tiga yang dibulatkan sama dengan Math.cbrt di browser. */
    private static function cbrt(float $x): float
    {
        if ($x == 0.0) {
            return 0.0;
        }
        $y = ($x < 0 ? -1 : 1) * abs($x) ** (1 / 3);

        return $y - ($y * $y * $y - $x) / (3 * $y * $y);
    }

    private static function rgb(string $h): array
    {
        return array_map(fn ($i) => self::keLinear(hexdec(substr($h, $i, 2)) / 255), [1, 3, 5]);
    }

    public static function oklch(string $h): array
    {
        [$r, $g, $b] = self::rgb($h);
        $l = self::cbrt(.4122214708 * $r + .5363325363 * $g + .0514459929 * $b);
        $m = self::cbrt(.2119034982 * $r + .6806995451 * $g + .1073969566 * $b);
        $s = self::cbrt(.0883024619 * $r + .2817188376 * $g + .6299787005 * $b);
        $L = .2104542553 * $l + .793617785 * $m - .0040720468 * $s;
        $A = 1.9779984951 * $l - 2.428592205 * $m + .4505937099 * $s;
        $B = .0259040371 * $l + .7827717662 * $m - .808675766 * $s;

        return ['L' => $L, 'C' => hypot($A, $B), 'H' => fmod(atan2($B, $A) * 180 / M_PI + 360, 360)];
    }

    public static function hexDari(float $L, float $C, float $H): string
    {
        for ($c = $C; ; $c -= .004) {
            $x = max(0, $c);
            $a = $x * cos($H * M_PI / 180);
            $b = $x * sin($H * M_PI / 180);
            $l = ($L + .3963377774 * $a + .2158037573 * $b) ** 3;
            $m = ($L - .1055613458 * $a - .0638541728 * $b) ** 3;
            $s = ($L - .0894841775 * $a - 1.291485548 * $b) ** 3;
            $v = [4.0767416621 * $l - 3.3077115913 * $m + .2309699292 * $s, -1.2684380046 * $l + 2.6097574011 * $m - .3413193965 * $s, -.0041960863 * $l - .7034186147 * $m + 1.707614701 * $s];
            if ($x == 0 || ($v[0] > -.0005 && $v[0] < 1.0005 && $v[1] > -.0005 && $v[1] < 1.0005 && $v[2] > -.0005 && $v[2] < 1.0005)) {
                return '#'.implode('', array_map(fn ($y) => str_pad(dechex((int) self::bulat(255 * self::keSrgb(min(1, max(0, $y))))), 2, '0', STR_PAD_LEFT), $v));
            }
        }
    }

    /** Math.round di browser: setengah selalu ke atas. */
    private static function bulat(float $x): float
    {
        return floor($x + .5);
    }

    private static function terang(string $h): float
    {
        [$r, $g, $b] = self::rgb($h);

        return .2126 * $r + .7152 * $g + .0722 * $b;
    }

    public static function kontras(string $a, string $b): float
    {
        $x = self::terang($a);
        $y = self::terang($b);

        return (max($x, $y) + .05) / (min($x, $y) + .05);
    }

    /** Geser terang sampai terbaca di atas semua latar. */
    private static function terbaca(float $L, float $C, float $H, array $latar, int $arah, float $min = 4.6): string
    {
        $h = self::hexDari($L, $C, $H);
        $kurang = fn ($h) => array_filter($latar, fn ($x) => self::kontras($h, $x) < $min);
        for ($i = 0; $i < 80 && $kurang($h); $i++) {
            $L = min(1, max(0, $L + $arah * .01));
            $h = self::hexDari($L, $C, $H);
        }

        return $h;
    }

    private static function jarak(float $a, float $b): float
    {
        $d = fmod(abs($a - $b), 360);

        return $d > 180 ? 360 - $d : $d;
    }
}
