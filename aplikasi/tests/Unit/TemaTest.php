<?php

namespace Tests\Unit;

use App\Rapor\Tema;
use PHPUnit\Framework\TestCase;

class TemaTest extends TestCase
{
    /** Turunan warna sama persis dengan tema() di versi demo. */
    public function test_warna_sama_dengan_versi_demo(): void
    {
        foreach (json_decode(file_get_contents(__DIR__.'/../acuan/paritas.json'), true)['tema'] as $x) {
            $this->assertSame($x['hasil'], Tema::tema($x['warna']), $x['warna']);
        }
    }

    public function test_teks_tetap_terbaca(): void
    {
        foreach (array_keys(Tema::SIAP) as $w) {
            if ($v = Tema::tema($w)) {
                $this->assertGreaterThanOrEqual(4.5, Tema::kontras($v['a1'], '#ffffff'), $w);
                $this->assertGreaterThanOrEqual(4.5, Tema::kontras($v['putihAtas'], '#ffffff'), $w);
            }
        }
        $this->assertSame('', Tema::gaya('#007A3D'));
        $this->assertStringStartsWith('.peran-wali{--bg:light-dark(', Tema::gaya('#0f5fb8', '.peran-wali'));
        $this->assertSame(['admin' => '#007a3d', 'wali' => '#0f5fb8', 'mapel' => '#007a3d', 'masuk' => '#007a3d'], Tema::rapikan(['warna' => ['wali' => '#0F5FB8', 'mapel' => 'red', 'masuk' => '#12345']])['warna']);
    }
}
