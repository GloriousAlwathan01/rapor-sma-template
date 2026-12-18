<?php

namespace App\Rapor\Excel;

/** Mengenali kolom dari judulnya, jadi file milik sekolah bisa langsung dipakai, termasuk yang judulnya dua baris seperti unduhan Dapodik. */
final class Daftar
{
    public const MURID = ['nama' => '/^nama(lengkap)?(siswa|murid|pesertadidik|pd)?$/', 'nisnis' => '/^(nisnisn|nisdannisn|nipdnisn)$/', 'nisn' => '/^(nisn|nomorinduksiswanasional)$/', 'nis' => '/^(nis|nipd|no(mor)?induk(siswa|sekolah)?)$/', 'jenis_kelamin' => '/^(jk|lp|pl|(jenis)?kelamin|gender)$/', 'ttl' => '/^(ttl|tempat(dan)?(tanggal|tgl)lahir)$/', 'tempat_lahir' => '/^(tempatlahir|tmptlahir)$/', 'tanggal_lahir' => '/^(tanggal|tgl)lahir$/', 'agama' => '/^agama$/', 'status_keluarga' => '/^status(dalam|dlm)?keluarga$/', 'anak_ke' => '/^anakke/', 'alamat' => '/^alamat(lengkap|siswa|murid|rumah|pesertadidik)?$/', 'telepon' => '/^((no|nomor)?(telepon|telp|tlp|hp|wa|handphone)(hp|siswa|murid|rumah)?)$/', 'sekolah_asal' => '/^(sekolahasal|asalsekolah|asalsmp(mts)?)$/', 'diterima_kelas' => '/^diterimadi(kelas)$/', 'diterima_tanggal' => '/^diterima(pada|di)?(tanggal|tgl)$/', 'ayah' => '/^((nama|dataayahnama)ayah|ayah|dataayahnama)$/', 'ibu' => '/^(nama(ibu)(kandung)?|ibu|dataibunama)$/', 'pekerjaan_ayah' => '/^((pe)?kerja(an)?ayah|dataayahpekerjaan)$/', 'pekerjaan_ibu' => '/^((pe)?kerja(an)?ibu|dataibupekerjaan)$/', 'alamat_ortu' => '/^alamat(orangtua|ortu)(wali)?$/', 'telepon_ortu' => '/^(no|nomor)?(telepon|telp|hp|wa)(orangtua|ortu)(wali)?$/', 'wali' => '/^(nama)?wali(murid|siswa)?$|^datawalinama$/', 'alamat_wali' => '/^alamatwali$/', 'telepon_wali' => '/^(no|nomor)?(telepon|telp|hp)wali$/', 'pekerjaan_wali' => '/^((pe)?kerja(an)?wali|datawalipekerjaan)$/', 'kelas' => '/^((nama)?(kelas|rombel)(saatini)?|rombonganbelajar|kelassekarang)$/'];

    public const GURU = ['nama' => '/^nama(lengkap)?(guru|ptk|pendidik)?(dan|beserta|dengan)?(gelar)?$/', 'nip' => '/^nip$/', 'wali' => '/^(walikelas|kelaswali|waliuntukkelas)$/'];

    /** @return array{baris: array<int, array{di: string, lembar: string, isi: array<string, string|int|float>}>, kolom: string[]} */
    public static function ambil(array $buku, array $pola, int $minimal): array
    {
        $hasil = ['baris' => [], 'kolom' => []];
        foreach ($buku as $nama => $lembar) {
            if (! $j = self::cariJudul($lembar, $pola, $minimal)) {
                continue;
            }
            $hasil['kolom'] = array_values(array_unique([...$hasil['kolom'], ...array_keys($j['kolom'])]));
            foreach ($lembar as $r => $sel) {
                if ($r < $j['mulai']) {
                    continue;
                }
                $o = [];
                foreach ($j['kolom'] as $k => $daftar) {
                    foreach ($daftar as $c) {
                        if (($sel[$c] ?? '') !== '' && $sel[$c] !== '-') {
                            $o[$k] = $sel[$c];
                            break;
                        }
                    }
                }
                if ($o) {
                    $hasil['baris'][] = ['di' => (count($buku) > 1 ? "$nama baris " : 'Baris ').$r, 'lembar' => (string) $nama, 'isi' => $o];
                }
            }
        }

        return $hasil;
    }

    /** Baris judul adalah baris pertama yang punya kolom nama dan cukup kolom lain yang dikenal. */
    private static function cariJudul(array $lembar, array $pola, int $minimal): ?array
    {
        $rapat = fn ($v) => preg_replace('/[^a-z]/', '', mb_strtolower((string) $v));
        for ($r = 1; $r <= 20; $r++) {
            $a = array_map($rapat, $lembar[$r] ?? []);
            $b = array_map($rapat, $lembar[$r + 1] ?? []);
            $dua = collect($a)->contains(fn ($x, $c) => preg_match('/^data(ayah|ibu|wali)$/', $x) && preg_match('/^(nama|pekerjaan)/', $b[$c] ?? ''));
            $kolom = [];
            ksort($a);
            foreach ($a as $c => $x) {
                $l = $dua && ($b[$c] ?? '') !== '' && $b[$c] !== $x ? $x.$b[$c] : $x;
                foreach ($pola as $k => $p) {
                    if ($l !== '' && preg_match($p, $l)) {
                        $kolom[$k][] = $c;
                        break;
                    }
                }
            }
            if (isset($kolom['nama']) && count($kolom) >= $minimal) {
                return ['kolom' => $kolom, 'mulai' => $r + ($dua ? 2 : 1)];
            }
        }

        return null;
    }
}
