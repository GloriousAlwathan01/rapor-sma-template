<?php

namespace App\Rapor;

/** Kalimat otomatis di rapor. Teks yang diedit guru disimpan terpisah dan selalu didahulukan. */
final class Deskripsi
{
    public function __construct(private readonly Aturan $aturan) {}

    /**
     * @param  string[]  $tp
     * @param  array{k: string[], p: string[]}  $tanda  TP yang dikuasai (k) dan yang perlu ditingkatkan (p)
     */
    public function merdeka(?float $n, array $tp, array $tanda): string
    {
        if ($n === null) {
            return '';
        }
        $k = array_values(array_filter($tp, fn ($t) => in_array($t, $tanda['k'], true)));
        $p = array_values(array_filter($tp, fn ($t) => in_array($t, $tanda['p'], true)));
        $sisa = array_values(array_filter($tp, fn ($t) => ! in_array($t, $p, true)));
        $semua = $tp ?: ['seluruh tujuan pembelajaran semester ini'];
        $utama = $k ?: ($tp ? $sisa : $semua);
        $hal = $utama ? ' dalam hal '.self::gabung($utama) : ' secara umum';
        $perlu = $p ? 'Perlu peningkatan dalam hal '.self::gabung($p).'.' : '';
        $b = $this->aturan->batas;
        if ($n >= $b['sb']) {
            return "Mencapai kompetensi dengan sangat baik$hal. ".($perlu ?: 'Dapat dikembangkan lebih lanjut melalui kegiatan pengayaan.');
        }
        if ($n >= $b['baik']) {
            return "Mencapai kompetensi dengan baik$hal. ".($perlu ?: 'Perlu latihan lanjutan agar penguasaannya semakin mantap.');
        }
        if ($n >= $b['kktp']) {
            return "Mencapai kompetensi dengan cukup baik$hal. ".($perlu ?: 'Perlu penguatan melalui latihan rutin agar hasilnya terus meningkat.');
        }
        $dampingi = $n >= $b['intensif'];
        $kurang = $p ?: array_values(array_filter($semua, fn ($t) => ! in_array($t, $k, true)));
        $awal = $k ? 'Mulai mencapai kompetensi dalam hal '.self::gabung($k).'.' : ($dampingi ? 'Mulai menunjukkan perkembangan dalam mengikuti pembelajaran.' : 'Masih berada pada tahap awal dalam mencapai kompetensi.');
        $hal = $kurang ? 'dalam hal '.self::gabung($kurang) : 'agar penguasaannya konsisten';

        return $dampingi ? "$awal Perlu pendampingan $hal." : "$awal Perlu bimbingan intensif $hal, disertai pendampingan belajar di rumah.";
    }

    /**
     * TP tertinggi dan terendah dari nilainya. Bila nilai TP kurang dari dua, dipakai tanda dari guru.
     *
     * @param  array<string, float|int|null>  $nilaiTp  teks TP => nilai, sesuai urutan TP
     */
    public function tanda(array $nilaiTp, ?array $tandaGuru = null): array
    {
        $v = array_filter($nilaiTp, fn ($x) => $x !== null);
        if (count($v) < 2) {
            return ['k' => $tandaGuru['k'] ?? [], 'p' => $tandaGuru['p'] ?? []];
        }
        $atas = max($v);
        $bawah = min($v);
        $cari = fn ($n) => array_map('strval', array_keys(array_filter($v, fn ($x) => $x == $n)));

        return match (true) {
            $atas == $bawah => ['k' => array_map('strval', array_keys($v)), 'p' => []],
            $bawah >= $this->aturan->batas['sb'] => ['k' => $cari($atas), 'p' => []],
            default => ['k' => $cari($atas), 'p' => $cari($bawah)],
        };
    }

    /** @param 'nilai'|'ket' $aspek */
    public function kurtilas(string $mapel, ?float $n, string $aspek): string
    {
        $p = substr((new Hitung($this->aturan))->predikat($n), 0, 1);

        return $p === '' ? '' : (Acuan::ambil('khusus13')[$mapel][$aspek][$p] ?? Acuan::ambil('teks13')[$aspek][$p]);
    }

    public static function sikap(string $predikat): string
    {
        return Acuan::ambil('sikap13')[$predikat] ?? '';
    }

    public static function ekstrakurikuler(string $nama, string $predikat): string
    {
        $i = array_search($predikat, Acuan::ambil('predikat'), true);
        if ($nama === '' || $i === false) {
            return '';
        }

        return Acuan::ambil('ekskul13')[mb_strtolower(trim($nama))][$i] ?? [
            "Sangat baik, aktif dan disiplin dalam kegiatan $nama.", "Baik, mengikuti kegiatan $nama dengan tertib.",
            "Cukup baik, perlu lebih rutin mengikuti kegiatan $nama.", "Perlu meningkatkan kehadiran dan keaktifan dalam kegiatan $nama.",
        ][$i];
    }

    public static function kokurikuler(array $baik, array $perlu, string $tema = ''): string
    {
        $pilih = fn ($isi) => array_values(array_filter(Acuan::ambil('dimensi'), fn ($d) => in_array($d[0], $isi, true)));
        $t = [];
        if ($b = $pilih($baik)) {
            $t[] = 'Ananda sudah baik dalam '.self::gabung(array_column($b, 0)).', yang terlihat dari kemampuan '.implode(' serta ', array_column($b, 1)).($tema !== '' ? " pada tema $tema" : '').'.';
        }
        if ($p = $pilih($perlu)) {
            $t[] = 'Ananda masih perlu berlatih dalam '.implode(' serta ', array_column($p, 2)).'.';
        }

        return implode(' ', $t);
    }

    public static function gabung(array $a): string
    {
        $a = array_values(array_filter($a));
        $p = array_filter($a, fn ($x) => str_contains($x, ',')) ? ';' : ',';
        $akhir = array_pop($a);

        return match (true) {
            $a === [] => (string) $akhir,
            count($a) === 1 && $p === ',' => "$a[0] dan $akhir",
            default => implode("$p ", $a)."$p dan $akhir",
        };
    }
}
