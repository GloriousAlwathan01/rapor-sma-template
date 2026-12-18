<?php

namespace Tests\Feature;

use App\Models\AnggotaKelas;
use App\Models\Murid;
use App\Models\Nilai;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Rapor\Hitung;
use App\Rapor\PindahData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PindahDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_demo_pindah_utuh_dan_nilainya_dihitung_sama(): void
    {
        $o = json_decode(file_get_contents(database_path('data/contoh.json')), true);
        $h = app(PindahData::class)->jalankan($o);
        $this->assertSame(count($o['guru']), $h['jumlah']['guru']);
        $this->assertSame(count($o['siswa']), AnggotaKelas::count());
        $this->assertSame(count($o['kelas']), $h['jumlah']['kelas']);
        $asli = 0;
        foreach ($o['siswa'] as $m) {
            foreach ($m['sem'] as $d) {
                $asli += count(array_filter($d['nilai'], fn ($x) => $x !== null));
            }
        }
        $this->assertSame($asli, Nilai::whereNotNull('akhir')->count());

        $hitung = new Hitung(Sekolah::first()->aturanNilai());
        $periksa = 0;
        foreach (Nilai::with('tp', 'mapel', 'anggota.nilaiUjian.ujian', 'anggota.rapor')->get() as $n) {
            $ujian = $n->anggota->nilaiUjian->where('semester', $n->semester)->whereIn('mapel_id', [0, $n->mapel_id])->map(fn ($u) => ['dihitung' => $u->ujian->dihitung, 'bobot' => $u->ujian->bobot, 'angka' => $u->angka])->all();
            $r = $n->anggota->rapor->firstWhere('semester', $n->semester);
            $x = $n->hitung($hitung, str_starts_with($n->mapel->kurikulum, 'k13'), $ujian, ['s' => $r?->sakit, 'i' => $r?->izin, 'a' => $r?->alpa]);
            foreach ($x as $k => $v) {
                if ($v !== null) {
                    $this->assertEquals($n->$k, $v);
                    $periksa++;
                }
            }
        }
        $this->assertGreaterThan(700, $periksa);
        $this->assertTrue(Pengguna::where('nama_pengguna', 'admin')->first()->admin);
        $this->assertStringStartsWith('$2y$', Pengguna::first()->kata_sandi);
    }

    public function test_pemindahan_ditolak_bila_database_sudah_berisi(): void
    {
        Murid::create(['nama' => 'Sudah Ada']);
        $this->artisan('rapor:contoh')->assertFailed();
        $this->assertSame(1, Murid::count());
    }
}
