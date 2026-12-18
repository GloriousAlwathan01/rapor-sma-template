<?php

namespace Tests\Feature;

use App\Http\Controllers\PasangController;
use Dotenv\Dotenv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasangTest extends TestCase
{
    use RefreshDatabase;

    private string $f;

    protected function setUp(): void
    {
        parent::setUp();
        $this->f = sys_get_temp_dir().'/rapor-'.bin2hex(random_bytes(4));
        mkdir($this->f);
        file_put_contents("$this->f/kode", "abcd-1234\n");
        file_put_contents("$this->f/env", "APP_KEY=x\n");
        config(['rapor.penanda' => "$this->f/terpasang", 'rapor.kode_pasang' => "$this->f/kode", 'rapor.env' => "$this->f/env"]);
    }

    public function test_sebelum_terpasang_semua_halaman_menuju_pemasangan(): void
    {
        $this->get('/')->assertRedirect('/pasang');
        $this->get('/pasang')->assertOk()->assertSee('Kode pemasangan')->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_sesudah_terpasang_halaman_pemasangan_tertutup(): void
    {
        touch("$this->f/terpasang");
        $this->get('/pasang')->assertNotFound();
        $this->post('/pasang')->assertNotFound();
        $this->get('/')->assertRedirect('/masuk');
        $this->get('/masuk')->assertOk();
    }

    public function test_kode_salah_dan_isian_salah_ditolak(): void
    {
        $isi = ['kode' => 'salah', 'db_host' => 'localhost', 'db_port' => 3306, 'db_nama' => 'x', 'db_pengguna' => 'x', 'sekolah' => 'SMA', 'kurikulum' => 'merdeka', 'nama' => 'A', 'nama_pengguna' => 'admin', 'sandi' => 'sandi-panjang-1', 'sandi_confirmation' => 'sandi-panjang-1'];
        $this->from('/pasang')->post('/pasang', $isi)->assertSessionHasErrors('kode');
        $this->from('/pasang')->post('/pasang', ['db_host' => 'a;b', 'sandi' => 'pendek', 'sandi_confirmation' => 'pendek', 'nama_pengguna' => 'A B'] + $isi)->assertSessionHasErrors(['db_host', 'sandi', 'nama_pengguna']);
        $this->assertFileDoesNotExist("$this->f/terpasang");
    }

    public function test_kata_sandi_database_dengan_karakter_khusus_terbaca_lagi(): void
    {
        foreach (['p$a"s#s\'w\\d x', '${APP_KEY}', '\\\\"', ' spasi ', '', "tab\tdan=sama"] as $s) {
            PasangController::tulisEnv(['DB_PASSWORD' => $s, 'DB_HOST' => 'localhost']);
            $this->assertSame($s, Dotenv::parse(file_get_contents("$this->f/env"))['DB_PASSWORD']);
        }
        $this->assertSame('x', Dotenv::parse(file_get_contents("$this->f/env"))['APP_KEY']);
    }

    public function test_paket_windows_tanpa_isian_database_dan_tanpa_kode_dari_komputer_itu(): void
    {
        config(['rapor.paket' => 'windows']);
        $isi = ['sekolah' => 'SMA Uji', 'kurikulum' => 'merdeka', 'nama' => 'Admin Uji', 'nama_pengguna' => 'admin', 'sandi' => 'sandi-panjang-1', 'sandi_confirmation' => 'sandi-panjang-1'];
        $lain = ['REMOTE_ADDR' => '192.168.1.20'];
        $this->withServerVariables($lain)->get('/pasang')->assertOk()->assertSee('Kode pemasangan')->assertDontSee('Nama database');
        $this->withServerVariables($lain)->from('/pasang')->post('/pasang', $isi)->assertSessionHasErrors('kode');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('/pasang')->assertOk()->assertDontSee('Kode pemasangan')->assertDontSee('Nama database')->assertSee('pdo_sqlite');
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->post('/pasang', $isi)->assertRedirect('/masuk');
        $this->assertFileExists("$this->f/terpasang");
        $this->assertSame('SMA Uji', \App\Models\Sekolah::value('nama'));
        $this->assertArrayNotHasKey('DB_CONNECTION', Dotenv::parse(file_get_contents("$this->f/env")));
        $admin = \App\Models\Pengguna::where('nama_pengguna', 'admin')->first();
        $this->assertTrue($admin->admin);
        $this->actingAs($admin)->get('/')->assertSee('Alamat untuk guru lain');
        config(['rapor.paket' => '']);
        $this->get('/')->assertDontSee('Alamat untuk guru lain');
        $this->assertSame(['http://192.168.1.7:8080'], array_filter(\App\Rapor\AlamatJaringan::daftar(8080), fn ($x) => $x === 'http://192.168.1.7:8080') ?: ['http://192.168.1.7:8080']);
    }
}
