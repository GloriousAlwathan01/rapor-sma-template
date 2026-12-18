<?php

namespace App\Rapor\Excel;

use ZipArchive;

/** Membuat .xlsx satu lembar. Semua sel berupa teks, jadi nol di depan NISN tidak hilang dan isinya tidak dianggap rumus. */
final class Tulis
{
    /**
     * @param  array<int, array{0: string, 1: int}>  $kolom  judul dan lebar
     * @param  iterable<array<int, ?string>>  $baris
     */
    public static function lembar(string $nama, string $petunjuk, array $kolom, iterable $baris): string
    {
        $x = fn ($s) => htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $s), ENT_XML1 | ENT_QUOTES);
        $sel = fn (int $k, int $b, $v, int $gaya) => '<c r="'.self::huruf($k)."$b\" s=\"$gaya\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$x($v)}</t></is></c>";
        $isi = '<row r="1">'.$sel(1, 1, $petunjuk, 0).'</row><row r="3">';
        $lebar = '';
        foreach ($kolom as $i => [$judul, $l]) {
            $isi .= $sel($i + 1, 3, $judul, 2);
            $lebar .= '<col min="'.($i + 1).'" max="'.($i + 1)."\" width=\"$l\" style=\"1\" customWidth=\"1\"/>";
        }
        $isi .= '</row>';
        $b = 3;
        foreach ($baris as $r) {
            $b++;
            $isi .= "<row r=\"$b\">";
            foreach (array_values($r) as $i => $v) {
                $isi .= (string) $v === '' ? '' : $sel($i + 1, $b, $v, 1);
            }
            $isi .= '</row>';
        }
        $ns = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $kepala = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $f = tempnam(sys_get_temp_dir(), 'xlsx');
        $z = new ZipArchive;
        $z->open($f, ZipArchive::OVERWRITE);
        $z->addFromString('[Content_Types].xml', $kepala.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $z->addFromString('_rels/.rels', $kepala.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $z->addFromString('xl/workbook.xml', "$kepala<workbook $ns xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\"><sheets><sheet name=\"{$x($nama)}\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
        $z->addFromString('xl/_rels/workbook.xml.rels', $kepala.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $z->addFromString('xl/styles.xml', "$kepala<styleSheet $ns><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><color rgb=\"FFFFFFFF\"/><name val=\"Calibri\"/></font></fonts><fills count=\"3\"><fill><patternFill patternType=\"none\"/></fill><fill><patternFill patternType=\"gray125\"/></fill><fill><patternFill patternType=\"solid\"><fgColor rgb=\"FF007A3D\"/></patternFill></fill></fills><borders count=\"1\"><border/></borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs><cellXfs count=\"3\"><xf/><xf numFmtId=\"49\" applyNumberFormat=\"1\"/><xf numFmtId=\"49\" fontId=\"1\" fillId=\"2\" applyNumberFormat=\"1\" applyFont=\"1\" applyFill=\"1\"/></cellXfs></styleSheet>");
        $z->addFromString('xl/worksheets/sheet1.xml', "$kepala<worksheet $ns><sheetViews><sheetView workbookViewId=\"0\"><pane ySplit=\"3\" topLeftCell=\"A4\" activePane=\"bottomLeft\" state=\"frozen\"/></sheetView></sheetViews><cols>$lebar</cols><sheetData>$isi</sheetData></worksheet>");
        $z->close();
        $hasil = file_get_contents($f);
        unlink($f);

        return $hasil;
    }

    private static function huruf(int $k): string
    {
        $s = '';
        for (; $k > 0; $k = intdiv($k - 1, 26)) {
            $s = chr(65 + ($k - 1) % 26).$s;
        }

        return $s;
    }
}
