<?php

namespace Tests\Unit;

use App\Rapor\Aturan;
use App\Rapor\Deskripsi;
use App\Rapor\Hitung;
use App\Rapor\MasaJabatan;
use PHPUnit\Framework\TestCase;

/** Membuktikan versi server menghitung sama persis dengan prototipe. Kasusnya dibuat oleh alat/ekspor-acuan.mjs. */
class ParitasTest extends TestCase
{
    private static array $kasus;

    public static function setUpBeforeClass(): void
    {
        self::$kasus = json_decode(file_get_contents(__DIR__.'/../acuan/paritas.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function aturan(array $h): Aturan
    {
        return Aturan::dari(['merdeka' => $h['merdeka'], 'pengetahuan' => $h['k13'], 'hadir' => $h['hadir']]);
    }

    public function test_deskripsi_merdeka_untuk_setiap_nilai(): void
    {
        $d = new Deskripsi(Aturan::dari());
        foreach (self::$kasus['deskripsi'] as $k) {
            $this->assertSame($k['hasil'], $d->merdeka($k['n'], $k['tps'], $k['st']), json_encode($k));
        }
    }

    public function test_nilai_akhir_dengan_berbagai_bobot_dan_saklar(): void
    {
        foreach (self::$kasus['hitung'] as $i => $k) {
            $a = self::aturan($k['hitung']);
            $h = new Hitung($a);
            $u = array_map(fn ($u) => ['dihitung' => $u['p'], 'bobot' => $u['b'], 'angka' => $k['ujian'][$u['id']][$u['cakup'] === 'umum' ? 'umum' : 'm'] ?? null], $k['hitung']['ujian']);
            $tp = [];
            foreach ($k['tps'] as $t) {
                $tp[$t] = $k['sum']['tp'][$t] ?? null;
            }
            $s = $k['sum13'];
            $g = fn (string ...$n) => array_map(fn ($x) => $s[$x] ?? null, $n);
            $this->assertSame($k['merdeka'], $h->nilaiAkhir($tp, $k['sum']['sts'], $k['sum']['sas'], $u, $k['absen']), "kasus $i");
            $this->assertSame($k['pengetahuan'], $h->pengetahuan($g('ph1', 'ph2', 'ph3'), $s['pts'] ?? null, $s['pas'] ?? null, $u, $k['absen']), "kasus $i");
            $this->assertSame($k['keterampilan'], $h->keterampilan($g('prk', 'prd', 'pry')), "kasus $i");
            $this->assertEquals($k['hadir'], $h->kehadiran($k['absen']), "kasus $i");
            $this->assertSame($k['tanda'], (new Deskripsi($a))->tanda($tp), "kasus $i");
        }
    }

    public function test_predikat_dan_deskripsi_kurtilas(): void
    {
        $h = new Hitung(Aturan::dari());
        $d = new Deskripsi(Aturan::dari());
        foreach (self::$kasus['kurtilas'] as $k) {
            $this->assertSame([$k['predikat'], $k['nilai'], $k['ket']], [$h->predikat($k['n']), $d->kurtilas($k['nama'], $k['n'], 'nilai'), $d->kurtilas($k['nama'], $k['n'], 'ket')], json_encode($k));
        }
    }

    public function test_ekstrakurikuler_kokurikuler_dan_kepala_sekolah(): void
    {
        foreach (self::$kasus['ekskul'] as $k) {
            $this->assertSame($k['hasil'], Deskripsi::ekstrakurikuler($k['nama'], $k['pred']));
        }
        foreach (self::$kasus['koku'] as $k) {
            $this->assertSame($k['hasil'], Deskripsi::kokurikuler($k['baik'], $k['perlu'], $k['tema']));
        }
        $l = [['nama' => 'C', 'nip' => '3', 'mulai' => '2026-07-01'], ['nama' => 'B', 'nip' => '2', 'mulai' => '2024-12-20'], ['nama' => 'A', 'nip' => '1', 'mulai' => null]];
        foreach (self::$kasus['kepala'] as $k) {
            $this->assertSame($k['hasil'], MasaJabatan::pada($l, $k['tahun'], $k['semester'], $k['tanggal'])['nama'], json_encode($k));
        }
    }
}
