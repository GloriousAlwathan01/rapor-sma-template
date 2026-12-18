<?php

namespace App\Rapor;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Foto selalu digambar ulang jadi JPEG kecil, sehingga lokasi dan isi lain di berkas asli tidak ikut tersimpan. */
final class Foto
{
    public static function bacaUnggahan(UploadedFile $f, int $lebar = 320, int $tinggi = 320): string
    {
        $g = self::buka($f);
        [$w, $h] = [imagesx($g), imagesy($g)];
        $s = min($w / $lebar, $h / $tinggi);
        [$pw, $ph] = [(int) round($lebar * $s), (int) round($tinggi * $s)];
        $x = imagecreatetruecolor($lebar, $tinggi);
        imagefill($x, 0, 0, imagecolorallocate($x, 255, 255, 255));
        imagecopyresampled($x, $g, 0, 0, intdiv($w - $pw, 2), intdiv($h - $ph, 4), $lebar, $tinggi, $pw, $ph);
        ob_start();
        imagejpeg($x, null, 85);

        return 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());
    }

    /** Foto halaman masuk: sisi terpanjang paling besar 1400 piksel, dikecilkan sampai di bawah 240 KB. */
    public static function lebar(UploadedFile $f): string
    {
        $g = self::buka($f);
        for ($sisi = 1400; ; $sisi = (int) ($sisi * .85)) {
            $s = min(1, $sisi / max(imagesx($g), imagesy($g)));
            $x = imagecreatetruecolor(max(1, (int) round(imagesx($g) * $s)), max(1, (int) round(imagesy($g) * $s)));
            imagecopyresampled($x, $g, 0, 0, 0, 0, imagesx($x), imagesy($x), imagesx($g), imagesy($g));
            ob_start();
            imagejpeg($x, null, 78);
            $d = ob_get_clean();
            if (strlen($d) < 180_000 || $sisi < 500) {
                return 'data:image/jpeg;base64,'.base64_encode($d);
            }
        }
    }

    /** Logo memakai PNG supaya latar transparannya tetap ada. */
    public static function logo(UploadedFile $f): string
    {
        $g = self::buka($f);
        $s = min(1, 256 / max(imagesx($g), imagesy($g)));
        $x = imagecreatetruecolor(max(1, (int) round(imagesx($g) * $s)), max(1, (int) round(imagesy($g) * $s)));
        imagealphablending($x, false);
        imagesavealpha($x, true);
        imagecopyresampled($x, $g, 0, 0, 0, 0, imagesx($x), imagesy($x), imagesx($g), imagesy($g));
        ob_start();
        imagepng($x);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    private static function buka(UploadedFile $f): \GdImage
    {
        $u = @getimagesize($f->getRealPath());
        $baca = match ($u[2] ?? null) {
            IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp', default => null,
        };
        $g = $baca && $u[0] * $u[1] <= 25_000_000 ? @$baca($f->getRealPath()) : false;
        if (! $g) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak bisa dibaca. Pakai JPG, PNG, atau WebP di bawah 25 megapiksel.']);
        }
        $putar = $u[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (@exif_read_data($f->getRealPath())['Orientation'] ?? 1) : 1;
        if ($d = [3 => 180, 6 => -90, 8 => 90][$putar] ?? 0) {
            $g = imagerotate($g, $d, 0);
        }

        return $g;
    }

    /** Hanya gambar titik yang boleh ditampilkan, karena SVG bisa membawa skrip. */
    public static function aman(?string $d): ?string
    {
        return $d && preg_match('#^data:image/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+$#D', $d) ? $d : null;
    }
}
