<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Rapor\PindahData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TampilanTest extends TestCase
{
    use RefreshDatabase;

    public function test_warna_tiap_peran_dan_halaman_masuk(): void
    {
        $f = sys_get_temp_dir().'/rapor-'.bin2hex(random_bytes(4));
        touch($f);
        config(['rapor.penanda' => $f]);
        app(PindahData::class)->jalankan(json_decode(file_get_contents(database_path('data/contoh.json')), true), 'x');
        Pengguna::query()->update(['wajib_ganti_sandi' => false]);
        $admin = Pengguna::where('admin', true)->first();
        $wali = Kelas::first()->wali;
        $guru = Pengguna::where('admin', false)->whereNotIn('id', Kelas::pluck('wali_id')->filter())->first();
        $this->get('/masuk')->assertOk()->assertDontSee('<style>', false)->assertSee('Rapor selesai tepat waktu');
        $this->actingAs($wali)->get('/tampilan')->assertForbidden();
        $this->flushSession()->actingAs($admin)->get('/tampilan')->assertOk()->assertSee('Halaman masuk');
        $gambar = imagecreatetruecolor(2400, 1600);
        ob_start();
        imagejpeg($gambar);
        $this->post('/tampilan', ['warna' => ['admin' => '#123a7a', 'wali' => '#B3202E', 'mapel' => '#007a3d', 'masuk' => '#0f5fb8'], 'posisi' => 'top', 'judul' => 'Selamat datang', 'kalimat' => '',
            'foto' => UploadedFile::fake()->createWithContent('gedung.jpg', ob_get_clean())])->assertRedirect('/tampilan');
        $t = Sekolah::first()->tampilan;
        $this->assertSame(['#123a7a', '#b3202e', '#007a3d', '#0f5fb8', 'top', 'Selamat datang'], [...array_values($t['warna']), $t['posisi'], $t['judul']]);
        $this->assertLessThan(260_000, strlen($t['foto']));
        $this->assertSame(1400, getimagesizefromstring(base64_decode(explode(',', $t['foto'])[1]))[0]);
        $this->post('/tampilan', ['warna' => ['admin' => 'merah'], 'posisi' => 'top'])->assertSessionHasErrors('warna.admin');
        $this->get('/')->assertSee(':root{--bg:light-dark(', false);
        $this->flushSession()->actingAs($wali)->get('/')->assertSee(\App\Rapor\Tema::gaya('#b3202e'), false);
        $this->flushSession()->actingAs($guru)->get('/')->assertDontSee('<style>', false);
        auth()->logout();
        $this->flushSession()->get('/masuk')->assertSee('Selamat datang')->assertSee('berfoto')->assertSee(\App\Rapor\Tema::gaya('#0f5fb8'), false);
        $this->actingAs($admin)->post('/tampilan', ['warna' => array_fill_keys(['admin', 'wali', 'mapel', 'masuk'], '#007a3d'), 'posisi' => 'center', 'hapus_foto' => 1]);
        $this->assertNull(Sekolah::first()->tampilan['foto']);
    }
}
