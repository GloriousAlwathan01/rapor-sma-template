<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Rapor\Cetakan;
use App\Rapor\PindahData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CetakTest extends TestCase
{
    use RefreshDatabase;

    private static function rapikan(array $r): array
    {
        unset($r['logo']);
        $r['ttd']['nipWali'] = trim($r['ttd']['nipWali'], '-');

        return self::urut(json_decode(json_encode($r), true));
    }

    private static function urut(array $a): array
    {
        if (! array_is_list($a)) {
            ksort($a);
        }

        return array_map(fn ($x) => is_array($x) ? self::urut($x) : $x, $a);
    }

    /** Isi setiap rapor dan template kosong sama dengan susunRapor() di versi demo, yang dipakai membuat PDF dan Excel. */
    public function test_isi_cetak_sama_dengan_versi_demo(): void
    {
        app(PindahData::class)->jalankan(json_decode(file_get_contents(database_path('data/contoh.json')), true), 'x');
        $paket = [];
        foreach (Kelas::all() as $k) {
            foreach ([1, 2] as $s) {
                $paket["$k->tahun_ajaran|$k->nama|$s"] = Cetakan::buat($k, $s);
            }
        }
        $n = 0;
        foreach (json_decode(file_get_contents(base_path('tests/acuan/paritas.json')), true)['cetak'] as $x) {
            $p = $paket["{$x['tahun']}|{$x['kelas']}|{$x['s']}"];
            $r = $x['nisn'] === null ? $p['kosong'] : collect($p['rapor'])->first(fn ($y) => $y['r']['kiri'][1][1] === $x['nisn'] || str_contains($y['r']['kiri'][3][1] ?? '', $x['nisn']))['r'];
            $this->assertSame(self::rapikan($x['r']), self::rapikan($r), "{$x['kelas']} {$x['nisn']} semester {$x['s']}");
            $n++;
        }
        $this->assertGreaterThan(100, $n);
    }
}
