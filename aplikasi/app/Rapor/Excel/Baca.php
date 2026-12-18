<?php

namespace App\Rapor\Excel;

use InvalidArgumentException;
use XMLReader;
use ZipArchive;

/** Pembaca .xlsx sederhana: isi sel saja, tanggal jadi tahun-bulan-tanggal, angka tetap angka. */
final class Baca
{
    private const MAKS_BARIS = 6000;

    private const MAKS_KOLOM = 120;

    private const MAKS_UKURAN = 80 * 1024 * 1024;

    private ZipArchive $zip;

    private array $teks = [];

    private array $gayaTanggal = [];

    private bool $sejak1904 = false;

    /** @return array<string, array<int, array<int, string|int|float>>> nama lembar => nomor baris => nomor kolom => isi */
    public static function berkas(string $jalur): array
    {
        return (new self)->baca($jalur);
    }

    private function baca(string $jalur): array
    {
        $this->zip = new ZipArchive;
        if ($this->zip->open($jalur, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('File tidak bisa dibuka. Simpan ulang sebagai .xlsx, lalu coba lagi.');
        }
        try {
            $total = 0;
            for ($i = 0; $i < $this->zip->numFiles; $i++) {
                $total += $this->zip->statIndex($i)['size'] ?? 0;
            }
            if ($total > self::MAKS_UKURAN) {
                throw new InvalidArgumentException('Isi file terlalu besar. Hapus gambar dan lembar yang tidak dipakai, lalu coba lagi.');
            }
            $buku = $this->xml('xl/workbook.xml') ?? throw new InvalidArgumentException('File ini bukan .xlsx. Simpan ulang sebagai .xlsx, lalu coba lagi.');
            $this->sejak1904 = in_array((string) ($buku->workbookPr['date1904'] ?? ''), ['1', 'true'], true);
            $this->bacaTeks();
            $this->bacaGaya();
            $alamat = [];
            foreach ($this->xml('xl/_rels/workbook.xml.rels')?->Relationship ?? [] as $r) {
                $t = (string) $r['Target'];
                $alamat[(string) $r['Id']] = str_starts_with($t, '/') ? ltrim($t, '/') : "xl/$t";
            }
            $hasil = [];
            foreach ($buku->sheets->sheet ?? [] as $s) {
                $id = (string) $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                if (isset($alamat[$id]) && str_contains($alamat[$id], 'worksheets/')) {
                    $hasil[trim((string) $s['name'])] = $this->lembar($alamat[$id]);
                }
            }

            return $hasil;
        } finally {
            $this->zip->close();
        }
    }

    /** Sebagian program menulis awalan seperti <x:row>. */
    private function isi(string $nama): string|false
    {
        $isi = $this->zip->getFromName($nama);

        return $isi !== false && str_contains(substr($isi, 0, 600), '<x:') ? preg_replace('#<(/?)x:#', '<$1', $isi) : $isi;
    }

    private function xml(string $nama): ?\SimpleXMLElement
    {
        $isi = $this->isi($nama);
        $x = $isi === false ? false : @simplexml_load_string($isi, options: LIBXML_NONET);

        return $x ?: null;
    }

    private function bacaTeks(): void
    {
        foreach ($this->xml('xl/sharedStrings.xml')?->si ?? [] as $si) {
            $this->teks[] = $this->gabungTeks($si);
        }
    }

    /** Teks berformat dipecah di <r>, sedangkan <rPh> hanya cara baca dan diabaikan. */
    private function gabungTeks(\SimpleXMLElement $x): string
    {
        $t = (string) $x->t;
        foreach ($x->r as $r) {
            $t .= (string) $r->t;
        }

        return $t;
    }

    private function bacaGaya(): void
    {
        $x = $this->xml('xl/styles.xml');
        $buatan = [];
        foreach ($x?->numFmts?->numFmt ?? [] as $f) {
            $buatan[(int) $f['numFmtId']] = (string) $f['formatCode'];
        }
        $i = 0;
        foreach ($x?->cellXfs?->xf ?? [] as $xf) {
            $id = (int) $xf['numFmtId'];
            $pola = preg_replace('/"[^"]*"|\\\\.|\[[^\]]*\]/', '', $buatan[$id] ?? '');
            $this->gayaTanggal[$i++] = ($id >= 14 && $id <= 17) || $id === 22 || ($id >= 27 && $id <= 36) || ($id >= 50 && $id <= 58) || preg_match('/[yd]/i', $pola) === 1;
        }
    }

    private function lembar(string $nama): array
    {
        $isi = $this->isi($nama);
        $r = new XMLReader;
        if ($isi === false || ! $r->XML($isi, null, LIBXML_NONET | LIBXML_COMPACT)) {
            return [];
        }
        $baris = [];
        $n = 0;
        $lanjut = $r->read();
        while ($lanjut) {
            if ($r->nodeType === XMLReader::ELEMENT && $r->localName === 'row') {
                $n = (int) ($r->getAttribute('r') ?: $n + 1);
                if ($n > self::MAKS_BARIS) {
                    throw new InvalidArgumentException('Barisnya terlalu banyak. Bagi filenya, paling banyak '.self::MAKS_BARIS.' baris per lembar.');
                }
                $k = 0;
                foreach (simplexml_load_string($r->readOuterXml(), options: LIBXML_NONET)->c as $c) {
                    $k = $c['r'] ? self::kolom((string) $c['r']) : $k + 1;
                    $v = $k <= self::MAKS_KOLOM ? $this->sel($c) : '';
                    if ($v !== '') {
                        $baris[$n][$k] = $v;
                    }
                }
                $lanjut = $r->next();

                continue;
            }
            if ($r->nodeType === XMLReader::ELEMENT && $r->localName === 'mergeCell') {
                $this->gabungan($baris, (string) $r->getAttribute('ref'));
            }
            $lanjut = $r->read();
        }

        return $baris;
    }

    /** Judul yang selnya digabung berlaku untuk semua kolom di bawahnya. Hanya bagian atas lembar yang diisi. */
    private function gabungan(array &$baris, string $ref): void
    {
        if (! preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $ref, $m) || (int) $m[2] > 25) {
            return;
        }
        $v = $baris[(int) $m[2]][self::kolom($m[1])] ?? '';
        for ($b = (int) $m[2]; $v !== '' && $b <= min(25, (int) $m[4]); $b++) {
            for ($k = self::kolom($m[1]); $k <= min(self::MAKS_KOLOM, self::kolom($m[3])); $k++) {
                $baris[$b][$k] ??= $v;
            }
        }
    }

    private function sel(\SimpleXMLElement $c): string|int|float
    {
        $v = (string) $c->v;
        switch ((string) $c['t']) {
            case 's': return trim($this->teks[(int) $v] ?? '');
            case 'inlineStr': return trim($this->gabungTeks($c->is));
            case 'str': return trim($v);
            case 'd': return substr($v, 0, 10);
            case 'b': case 'e': return '';
        }
        if (! is_numeric($v)) {
            return trim($v);
        }
        $x = (float) $v;
        if (($this->gayaTanggal[(int) $c['s']] ?? false) && $x >= 1 && $x < 2958466) {
            $hari = (int) floor($x) + ($this->sejak1904 ? 1462 : 0);

            return gmdate('Y-m-d', ($hari - ($hari < 61 ? 25568 : 25569)) * 86400);
        }

        return floor($x) === $x && abs($x) < 1e15 ? (int) $x : $x;
    }

    private static function kolom(string $a): int
    {
        $n = 0;
        foreach (str_split(preg_replace('/\d+$/', '', $a)) as $h) {
            $n = $n * 26 + ord($h) - 64;
        }

        return $n;
    }
}
