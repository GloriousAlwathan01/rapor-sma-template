<?php

namespace Tests\Feature;

use App\Models\AnggotaKelas;
use App\Models\CatatanPerubahan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pengguna;
use App\Rapor\PindahData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    private string $f;

    protected function setUp(): void
    {
        parent::setUp();
        $this->f = sys_get_temp_dir().'/rapor-'.bin2hex(random_bytes(4));
        mkdir($this->f);
        touch("$this->f/terpasang");
        config(['rapor.penanda' => "$this->f/terpasang", 'rapor.pulihkan' => "$this->f/pulihkan"]);
        app(PindahData::class)->jalankan(json_decode(file_get_contents(database_path('data/contoh.json')), true), 'sandi-contoh-1');
        Pengguna::query()->update(['wajib_ganti_sandi' => false]);
    }

    /** Berganti orang berarti sesi baru, seperti di browser lain. */
    private function sebagai(Pengguna $p): static
    {
        return $this->flushSession()->actingAs($p);
    }

    private function akun(string $n): Pengguna
    {
        return Pengguna::where('nama_pengguna', $n)->firstOrFail();
    }

    public function test_setiap_halaman_selain_pintu_masuk_wajib_masuk(): void
    {
        $terbuka = ['pasang', 'masuk', 'pulihkan', 'up'];
        $n = 0;
        foreach (Route::getRoutes() as $r) {
            if (in_array($r->uri(), $terbuka, true) || str_starts_with($r->uri(), 'storage/')) {
                continue;
            }
            $this->assertContains('auth', $r->gatherMiddleware(), $r->uri());
            $alamat = '/'.preg_replace('/\{[^}]+\}/', '1', str_replace('{jenis}', 'murid', $r->uri()));
            foreach (array_diff($r->methods(), ['HEAD']) as $m) {
                $this->call($m, $alamat)->assertRedirect('/masuk');
                $n++;
            }
        }
        $this->assertGreaterThan(15, $n);
    }

    /** Semua akun dicoba ke semua alamat kelas, mapel, dan murid. */
    public function test_mengganti_alamat_tidak_membuka_kelas_orang_lain(): void
    {
        $kepsek = new Pengguna(['nama' => 'Kepala', 'nama_pengguna' => 'kepsek', 'kata_sandi' => 'x', 'wajib_ganti_sandi' => false]);
        $kepsek->pemantau = true;
        $kepsek->save();
        $tolak = $buka = 0;
        $cek = function (Pengguna $p, string $alamat, bool $boleh) use (&$tolak, &$buka) {
            $s = $this->sebagai($p)->get($alamat)->getStatusCode();
            $this->assertSame($boleh ? 200 : 403, $s, "$p->nama_pengguna membuka $alamat");
            $boleh ? $buka++ : $tolak++;
        };
        foreach (Pengguna::all() as $p) {
            $semua = $p->admin || $p->pemantau;
            foreach (Kelas::all() as $k) {
                $wali = $k->wali_id === $p->id;
                $mapel = $k->mapel()->get();
                $cek($p, "/kelas/$k->id", $semua || $wali || $mapel->contains('guru_id', $p->id));
                foreach ($mapel as $m) {
                    $cek($p, "/kelas/$k->id/mapel/$m->id", $semua || $wali || $m->guru_id === $p->id);
                }
                $cek($p, "/kelas/$k->id/murid/".AnggotaKelas::where('kelas_id', $k->id)->value('id'), $semua || $wali);
            }
            foreach (['/akun', '/akun/baru', "/akun/$kepsek->id", '/catatan'] as $u) {
                $cek($p, $u, $p->admin);
            }
        }
        $this->assertGreaterThan(500, $tolak);
        $this->assertGreaterThan(200, $buka);
    }

    public function test_alamat_yang_mencampur_dua_kelas_ditolak(): void
    {
        $wali = Pengguna::find(Kelas::where('nama', 'X-1')->value('wali_id'));
        $x1 = Kelas::where('nama', 'X-1')->first();
        $lain = Kelas::where('nama', 'X-2')->first();
        $this->sebagai($wali)->get("/kelas/$x1->id/murid/".$lain->anggota()->value('id'))->assertNotFound();
        $this->sebagai($wali)->get("/kelas/$x1->id/mapel/".$lain->mapel()->value('id'))->assertNotFound();
    }

    public function test_dashboard_hanya_memuat_kelas_yang_ditugaskan(): void
    {
        $mtk = Mapel::where('nama', 'Matematika')->firstOrFail();
        $guru = Pengguna::find($mtk->guru_id);
        $bukan = Kelas::whereDoesntHave('semuaMapel', fn ($q) => $q->where('guru_id', $guru->id))->where('wali_id', '!=', $guru->id)->pluck('id');
        $isi = $this->sebagai($guru)->get('/')->assertOk()->assertSee('Mapel yang Anda ajar')->assertDontSee('Semua kelas')->getContent();
        foreach ($bukan as $id) {
            $this->assertStringNotContainsString("/kelas/$id?", $isi);
            $this->assertStringNotContainsString("/kelas/$id/", $isi);
        }
        $this->sebagai($this->akun('admin'))->get('/?semester=1')->assertSee('Semua kelas')->assertSee('XII-2');
    }

    public function test_hak_isi_mengikuti_status_rapor(): void
    {
        $k = Kelas::where('nama', 'XI-1')->first();
        $m = $k->mapel()->whereNotNull('guru_id')->first();
        $guru = Pengguna::find($m->guru_id);
        $this->assertFalse($guru->can('isi', [$m, 1]), 'semester 1 sudah dikunci');
        $this->assertTrue($guru->can('isi', [$m, 2]));
        $this->assertFalse($k->wali->can('isiRapor', [$k, 1]));
        $this->assertTrue($k->wali->can('isiRapor', [$k, 2]));
        $this->assertFalse($this->akun('admin')->can('isi', [$m, 2]));
        $lain = Pengguna::whereNotIn('id', [$m->guru_id, $k->wali_id])->first();
        $this->assertFalse($lain->can('isi', [$m, 2]));
    }

    public function test_masuk_salah_sandi_dan_batas_percobaan(): void
    {
        $this->post('/masuk', ['nama_pengguna' => 'ADMIN ', 'sandi' => 'sandi-contoh-1'])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->akun('admin'));
        $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['nama_pengguna' => 'admin', 'sandi' => 'salah'])->assertSessionHasErrors(['nama_pengguna' => 'Nama pengguna atau kata sandi belum cocok.']);
        }
        $this->post('/masuk', ['nama_pengguna' => 'admin', 'sandi' => 'sandi-contoh-1'])->assertSessionHasErrors('nama_pengguna');
        $this->assertGuest();
        $this->travel(6)->minutes();
        $this->post('/masuk', ['nama_pengguna' => 'admin', 'sandi' => 'sandi-contoh-1'])->assertRedirect('/');
    }

    public function test_akun_nonaktif_langsung_keluar(): void
    {
        $g = Pengguna::where('admin', false)->first();
        $this->post('/masuk', ['nama_pengguna' => $g->nama_pengguna, 'sandi' => 'sandi-contoh-1']);
        $this->get('/')->assertOk();
        Pengguna::whereKey($g->id)->update(['aktif' => false]);
        Auth::forgetGuards();
        $this->get('/')->assertRedirect('/masuk');
        $this->assertGuest();
        $this->post('/masuk', ['nama_pengguna' => $g->nama_pengguna, 'sandi' => 'sandi-contoh-1'])->assertSessionHasErrors('nama_pengguna');
        $this->assertGuest();
    }

    public function test_atur_ulang_sandi_mengeluarkan_sesi_lama_dan_wajib_ganti(): void
    {
        $g = Pengguna::where('admin', false)->first();
        $this->post('/masuk', ['nama_pengguna' => $g->nama_pengguna, 'sandi' => 'sandi-contoh-1']);
        $this->get('/')->assertOk();
        $g->fresh()->forceFill(['kata_sandi' => 'sandi-awal-2', 'wajib_ganti_sandi' => true])->save();
        Auth::forgetGuards();
        $this->get('/')->assertRedirect('/masuk');
        $this->assertGuest();
        RateLimiter::clear('x');
        $this->post('/masuk', ['nama_pengguna' => $g->nama_pengguna, 'sandi' => 'sandi-awal-2']);
        $this->get('/')->assertRedirect('/ganti-sandi');
        $this->get('/profil')->assertRedirect('/ganti-sandi');
        $this->post('/ganti-sandi', ['sandi' => 'sandi-awal-2', 'sandi_confirmation' => 'sandi-awal-2'])->assertSessionHasErrors('sandi');
        $this->post('/ganti-sandi', ['sandi' => 'aaaaaaaaaa', 'sandi_confirmation' => 'aaaaaaaaaa'])->assertSessionHasErrors('sandi');
        $this->post('/ganti-sandi', ['sandi' => 'sandi-milik-3', 'sandi_confirmation' => 'sandi-milik-3'])->assertRedirect('/');
        Auth::forgetGuards();
        $this->get('/')->assertOk();
    }

    public function test_admin_mengelola_akun_dan_semuanya_tercatat(): void
    {
        $admin = $this->akun('admin');
        $this->sebagai($admin)->post('/akun', ['nama' => 'Guru Baru, S.Pd.', 'nama_pengguna' => 'Guru.Baru', 'aktif' => 0, 'kata_sandi' => 'titipan'])->assertRedirect('/akun');
        $b = $this->akun('guru.baru');
        $s = session('sandiBaru')['sandi'];
        $this->assertTrue(Hash::check($s, $b->kata_sandi) && $b->wajib_ganti_sandi && $b->aktif && ! $b->admin);
        $this->get('/akun')->assertSee($s);
        $this->get('/akun')->assertDontSee($s);
        $this->post('/akun', ['nama' => 'X', 'nama_pengguna' => 'guru.baru'])->assertSessionHasErrors('nama_pengguna');
        $this->post("/akun/$b->id", ['nama' => 'Guru Lama', 'nama_pengguna' => 'guru.baru', 'pemantau' => 1])->assertRedirect('/akun');
        $this->assertTrue($b->fresh()->pemantau);
        $this->post("/akun/$b->id/sandi");
        $this->assertFalse(Hash::check($s, $b->fresh()->kata_sandi));
        $this->post("/akun/$b->id/aktif", ['aktif' => 0]);
        $this->assertFalse($b->fresh()->aktif);
        $this->post("/akun/$admin->id/aktif", ['aktif' => 0])->assertForbidden();
        $this->post("/akun/$admin->id", ['nama' => 'A', 'nama_pengguna' => 'admin'])->assertSessionHasErrors('admin');
        $this->assertTrue($admin->fresh()->admin);
        $catatan = CatatanPerubahan::orderBy('id')->get();
        $this->assertSame(['Membuat akun Guru Baru, S.Pd.', 'Mengubah akun Guru Lama', 'Mengatur ulang kata sandi Guru Lama', 'Menonaktifkan akun Guru Lama'], $catatan->pluck('tindakan')->all());
        $this->assertSame('Guru Baru, S.Pd.', $catatan[1]->sebelum['nama']);
        $this->assertStringNotContainsString('$2y$', $catatan->toJson());
        $this->get('/catatan')->assertOk()->assertSee('Menonaktifkan akun Guru Lama');
    }

    public function test_guru_tidak_bisa_mengangkat_dirinya_jadi_admin(): void
    {
        $g = Pengguna::where('admin', false)->first();
        $this->sebagai($g)->post('/profil', ['nama' => 'Nama Baru', 'admin' => 1, 'pemantau' => 1, 'nama_pengguna' => 'admin2', 'kata_sandi' => 'x'])->assertRedirect();
        $b = $g->fresh();
        $this->assertSame(['Nama Baru', false, false, $g->nama_pengguna], [$b->nama, $b->admin, $b->pemantau, $b->nama_pengguna]);
        foreach (['/akun', "/akun/$g->id", "/akun/$g->id/sandi", "/akun/$g->id/aktif"] as $u) {
            $this->sebagai($b)->post($u, ['nama' => 'x', 'nama_pengguna' => 'xxx', 'admin' => 1])->assertForbidden();
        }
    }

    public function test_foto_digambar_ulang_dan_berkas_lain_ditolak(): void
    {
        $g = Pengguna::where('admin', false)->first();
        $this->sebagai($g)->post('/profil', ['nama' => $g->nama, 'foto' => UploadedFile::fake()->image('a.png', 900, 600)])->assertSessionHasNoErrors();
        $r = $this->get("/foto/$g->id")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame([320, 320], array_slice(getimagesizefromstring($r->getContent()), 0, 2));
        $this->post('/profil', ['nama' => $g->nama, 'foto' => UploadedFile::fake()->createWithContent('a.jpg', '<svg onload=alert(1)>')])->assertSessionHasErrors('foto');
        $g->fresh()->forceFill(['foto' => 'data:image/svg+xml;base64,PHN2Zz4='])->save();
        $this->get("/foto/$g->id")->assertNotFound();
    }

    public function test_pulihkan_admin_hanya_dengan_file_di_server(): void
    {
        $isi = ['kode' => 'kode-buatan-sendiri', 'nama_pengguna' => 'admin', 'sandi' => 'sandi-pulih-9', 'sandi_confirmation' => 'sandi-pulih-9'];
        $this->get('/pulihkan')->assertNotFound();
        $this->post('/pulihkan', $isi)->assertNotFound();
        file_put_contents("$this->f/pulihkan", "pendek\n");
        $this->post('/pulihkan', ['kode' => 'pendek'] + $isi)->assertNotFound();
        file_put_contents("$this->f/pulihkan", "kode-buatan-sendiri\n");
        $this->get('/pulihkan')->assertOk();
        $this->post('/pulihkan', ['kode' => 'salah'] + $isi)->assertSessionHasErrors('kode');
        $this->post('/pulihkan', ['nama_pengguna' => Pengguna::where('admin', false)->value('nama_pengguna')] + $isi)->assertSessionHasErrors('kode');
        $this->post('/pulihkan', $isi)->assertRedirect('/masuk');
        $this->assertFileDoesNotExist("$this->f/pulihkan");
        $this->post('/masuk', ['nama_pengguna' => 'admin', 'sandi' => 'sandi-pulih-9'])->assertRedirect('/');
    }
}
