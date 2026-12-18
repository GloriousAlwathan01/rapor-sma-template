<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Rapor\Lembar;
use App\Rapor\PindahData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LembarTest extends TestCase
{
    use RefreshDatabase;

    /** Satu rapor utuh dibandingkan dengan versi demo, untuk semua murid contoh. */
    public function test_isi_rapor_sama_dengan_versi_demo(): void
    {
        app(PindahData::class)->jalankan(json_decode(file_get_contents(database_path('data/contoh.json')), true), 'x');
        $kasus = json_decode(file_get_contents(base_path('tests/acuan/paritas.json')), true)['lembar'];
        $semua = [];
        foreach (Kelas::all() as $k) {
            foreach ([1, 2] as $s) {
                $semua["$k->tahun_ajaran|$k->nama|$s"] = Lembar::kelas($k, $s)->keyBy(fn ($l) => $l->anggota->murid->nisn);
            }
        }
        $n = 0;
        foreach ($kasus as $x) {
            $l = $semua["{$x['tahun']}|{$x['kelas']}|{$x['s']}"][$x['nisn']];
            $ket = "{$x['kelas']} {$x['nisn']} semester {$x['s']}";
            $this->assertSame($x['mapel'], $l->mapel->map(fn ($m) => [$m->nama, $l->namaMapel($m), $l->deskripsi($m), $l->kurtilas ? $l->deskripsi($m, 'keterampilan') : null])->all(), $ket);
            $this->assertSame($x['koku'], $l->kokurikuler(), $ket);
            $this->assertSame($x['eks'], array_map(Lembar::ekstrakurikuler(...), $l->rapor?->ekstrakurikuler ?? []), $ket);
            $this->assertSame($x['isi'], $l->terisi(), $ket);
            $this->assertSame($x['kurang'], array_values(array_diff($l->kurang(), ['kehadiran'])), $ket);
            $x['k13'] ? $this->assertSame($x['sikap'], [$l->sikap('sp'), $l->sikap('so')], $ket) : $this->assertSame($x['saran'], $l->saranCatatan(), $ket);
            $n++;
        }
        $this->assertGreaterThan(80, $n);
    }
}
