<?php

namespace Tests\Feature;

use App\Models\CatatanPerubahan;
use App\Models\Murid;
use App\Models\Nilai;
use App\Models\Pengguna;
use App\Rapor\Cadangan;
use App\Rapor\PindahData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class CadanganTest extends TestCase
{
    use RefreshDatabase;

    private string $f;

    protected function setUp(): void
    {
        parent::setUp();
        $this->f = sys_get_temp_dir().'/rapor-'.bin2hex(random_bytes(4));
        mkdir($this->f);
        touch("$this->f/terpasang");
        config(['rapor.penanda' => "$this->f/terpasang", 'rapor.cadangan' => "$this->f/cadangan", 'rapor.simpan_cadangan' => 3]);
        app(PindahData::class)->jalankan(json_decode(file_get_contents(database_path('data/contoh.json')), true), 'sandi-contoh-1');
        Pengguna::query()->update(['wajib_ganti_sandi' => false]);
    }

    /** Isi cadangan tanpa baris pertama, dengan JSON dirapikan supaya MySQL yang menata ulang JSON tetap dianggap sama. */
    private static function isi(string $file): array
    {
        $l = array_slice(explode("\n", trim(gzdecode(file_get_contents($file)))), 1);

        return array_map(function ($x) {
            $o = json_decode($x, true);
            foreach ($o['r'] as $k => $v) {
                if (is_string($v) && in_array($v[0] ?? '', ['{', '['], true) && ($j = json_decode($v, true)) !== null) {
                    $o['r'][$k] = $j;
                }
            }

            return $o;
        }, $l);
    }

    /** Syarat selesai Tahap 3B: data yang dipindahkan antara komputer sekolah (SQLite) dan hosting (MySQL) tetap sama. */
    public function test_data_sama_setelah_dipindah_ke_database_lain(): void
    {
        $a = "$this->f/a.jsonl.gz";
        $info = Cadangan::tulis($a);
        $this->assertSame(Murid::count(), $info['tabel']['murid']);
        $this->assertArrayNotHasKey('sessions', $info['tabel']);
        $tujuan = ['sqlite' => ['driver' => 'sqlite', 'database' => "$this->f/lain.sqlite", 'foreign_key_constraints' => true]];
        touch("$this->f/lain.sqlite");
        if (DB::getDriverName() !== 'mysql' && getenv('UJI_MYSQL_HOST')) {
            $tujuan['mysql'] = array_merge(config('database.connections.mysql'), ['host' => getenv('UJI_MYSQL_HOST'), 'database' => getenv('UJI_MYSQL_DATABASE') ?: 'rapor', 'username' => getenv('UJI_MYSQL_USERNAME') ?: 'rapor', 'password' => getenv('UJI_MYSQL_PASSWORD') ?: 'rapor']);
        }
        foreach ($tujuan as $nama => $c) {
            config(["database.connections.lain_$nama" => $c]);
            $n = Cadangan::pulihkan($a, "lain_$nama");
            $this->assertSame($info['tabel'], array_merge(array_fill_keys(array_keys($info['tabel']), 0), $n), $nama);
            Cadangan::tulis($b = "$this->f/b_$nama.jsonl.gz", "lain_$nama");
            $this->assertSame(self::isi($a), self::isi($b), "isi sama setelah dipindah ke $nama");
            /* dan kembali lagi */
            Cadangan::pulihkan($b);
            Cadangan::tulis($c2 = "$this->f/c_$nama.jsonl.gz");
            $this->assertSame(self::isi($a), self::isi($c2), "isi sama setelah kembali dari $nama");
            DB::purge("lain_$nama");
        }
        $this->assertSame(\App\Models\Kelas::count(), DB::table('kelas')->count());
    }

    public function test_cadangan_rusak_atau_lebih_baru_ditolak_tanpa_mengubah_data(): void
    {
        $a = "$this->f/a.jsonl.gz";
        Cadangan::tulis($a);
        $baris = explode("\n", trim(gzdecode(file_get_contents($a))));
        $n = Nilai::count();
        file_put_contents("$this->f/kurang.jsonl.gz", gzencode(implode("\n", array_slice($baris, 0, -5))."\n"));
        file_put_contents("$this->f/baru.jsonl.gz", gzencode(json_encode(['migrasi' => ['2099_01_01_000000_masa_depan']] + json_decode($baris[0], true))."\n"));
        file_put_contents("$this->f/bukan.jsonl.gz", gzencode("{\"app\":\"lain\"}\n"));
        foreach (['kurang' => 'tidak utuh', 'baru' => 'lebih baru', 'bukan' => 'bukan cadangan'] as $f => $pesan) {
            try {
                Cadangan::pulihkan("$this->f/$f.jsonl.gz");
                $this->fail($f);
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString($pesan, $e->getMessage());
            }
        }
        $this->assertGreaterThan(0, Nilai::count());
    }

    public function test_menu_cadangan(): void
    {
        $admin = Pengguna::where('admin', true)->first();
        $this->actingAs(Pengguna::where('admin', false)->first())->get('/cadangan')->assertForbidden();
        $this->flushSession()->actingAs($admin)->get('/cadangan')->assertOk()->assertSee('Belum ada cadangan');
        for ($i = 0; $i < 4; $i++) {
            $this->travel(1)->minutes();
            $this->post('/cadangan')->assertRedirect('/cadangan');
        }
        $daftar = Cadangan::daftar();
        $this->assertCount(3, $daftar, 'yang lama dihapus');
        $this->get('/cadangan')->assertSee($daftar[0]['nama']);
        $this->get('/cadangan/'.rawurlencode($daftar[0]['nama']))->assertOk()->assertDownload($daftar[0]['nama']);
        $this->get('/cadangan/..%2F..%2F.env')->assertNotFound();
        $berkas = fn () => UploadedFile::fake()->createWithContent('c.jsonl.gz', file_get_contents(config('rapor.cadangan').'/'.$daftar[0]['nama']));
        $this->post('/cadangan/pulihkan', ['file' => $berkas(), 'yakin' => 'ya'])->assertSessionHasErrors('yakin');
        Murid::first()->update(['nama' => 'Diubah Sesudah Cadangan']);
        $this->post('/cadangan/pulihkan', ['file' => $berkas(), 'yakin' => 'GANTI SEMUA DATA'])->assertRedirect('/masuk');
        $this->assertGuest();
        $this->assertFalse(Murid::where('nama', 'Diubah Sesudah Cadangan')->exists());
        $this->assertTrue(CatatanPerubahan::where('tindakan', 'like', 'Memulihkan seluruh data dari cadangan c.jsonl.gz%')->where('pengguna_id', $admin->id)->exists());
        $this->assertCount(3, Cadangan::daftar());
        $this->assertNotEmpty(array_filter(Cadangan::daftar(), fn ($x) => str_contains($x['nama'], 'sebelum dipulihkan')));
        $this->artisan('rapor:cadangan', ['berkas' => "$this->f/x.jsonl.gz"])->assertSuccessful();
        $this->artisan('rapor:pulihkan', ['berkas' => "$this->f/x.jsonl.gz", '--paksa' => true])->assertSuccessful();
        $this->artisan('rapor:pulihkan', ['berkas' => "$this->f/terpasang", '--paksa' => true])->assertFailed();
    }
}
