<?php

namespace Tests\Feature;

use App\Models\AnggotaKelas;
use App\Models\CatatanPerubahan;
use App\Models\Kelas;
use App\Models\KepalaSekolah;
use App\Models\Mapel;
use App\Models\MapelPilihan;
use App\Models\Murid;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\Pengguna;
use App\Models\Rapor;
use App\Models\Sekolah;
use App\Models\StatusRapor;
use App\Models\Ujian;
use App\Rapor\Excel\Baca;
use App\Rapor\Excel\Tulis;
use App\Rapor\ImporMurid;
use App\Rapor\NamaKelas;
use App\Rapor\PindahData;
use App\Rapor\SusunKelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DataSekolahTest extends TestCase
{
    use RefreshDatabase;

    private const TAHUN = '2026/2027';

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $f = sys_get_temp_dir().'/rapor-'.bin2hex(random_bytes(4));
        touch($f);
        config(['rapor.penanda' => $f]);
        $this->travelTo('2026-12-17 10:00');
    }

    private function contoh(): void
    {
        app(PindahData::class)->jalankan(json_decode(file_get_contents(database_path('data/contoh.json')), true), 'sandi-contoh-1');
        Pengguna::query()->update(['wajib_ganti_sandi' => false]);
        $this->admin = Pengguna::where('nama_pengguna', 'admin')->first();
        $this->actingAs($this->admin);
    }

    private function kosong(): void
    {
        Sekolah::create(['nama' => 'SMA Uji', 'kurikulum' => 'merdeka', 'aturan' => \App\Rapor\Aturan::bawaan()]);
        $p = new Pengguna(['nama' => 'Admin', 'nama_pengguna' => 'admin', 'kata_sandi' => 'sandi-contoh-1', 'wajib_ganti_sandi' => false]);
        $p->admin = true;
        $p->save();
        $this->actingAs($this->admin = $p);
    }

    private function excel(array $judul, array $baris): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('murid.xlsx', Tulis::lembar('Murid', 'Petunjuk', array_map(fn ($j) => [$j, 12], $judul), $baris));
    }

    public function test_excel_bergaya_dapodik_terbaca(): void
    {
        $this->kosong();
        $r = ImporMurid::rencana(Baca::berkas(base_path('tests/acuan/gaya-dapodik.xlsx')), self::TAHUN);
        $this->assertSame(['X-1', 'XI-1'], array_column($r['kelas'], 'nama'));
        $a = $r['kelas'][0]['isi'][0]['data'];
        $this->assertSame(['Aulia Contoh', '2601', '0091234567', 'P', '2010-05-21', '081234567890', 'Bapak Satu', 'Petani', 'Ibu Satu', 'Guru'], [$a['nama'], $a['nis'], $a['nisn'], $a['jenis_kelamin'], $a['tanggal_lahir'], $a['telepon'], $a['ayah'], $a['pekerjaan_ayah'], $a['ibu'], $a['pekerjaan_ibu']]);
        $b = $r['kelas'][0]['isi'][1]['data'];
        $this->assertSame(['0091234568', '2602', '2010-08-03', 'Khonghucu', ''], [$b['nisn'], $b['nis'], $b['tanggal_lahir'], $b['agama'], $b['pekerjaan_ibu']], 'nol depan NISN kembali, "Kelas 10-1" sama dengan X-1');
        $this->assertSame(['Citra Contoh', 'Dewa Contoh'], array_map(fn ($x) => $x['data']['nama'], $r['kelas'][1]['isi']));
        $this->assertCount(3, $r['tolak']);
        $this->assertStringContainsString('Baris 10: Aulia Contoh tertulis dua kali, sama dengan baris 6', $r['tolak'][0]);
        $this->assertStringContainsString('Baris 11: kelas "Alumni" tidak dikenali', $r['tolak'][1]);
        $this->assertSame('Baris 12: nama kosong', $r['tolak'][2]);
        $this->assertCount(2, $r['periksa'], 'tanggal 2010-13-40 dan NISN 12345');
        $this->assertSame(0, Murid::count(), 'pemeriksaan tidak menyimpan apa pun');
    }

    /** Syarat selesai Tahap 4: satu kelas berisi 36 murid dari Excel, dari nol sampai siap dipakai. */
    public function test_admin_menyiapkan_kelas_36_murid_dari_excel(): void
    {
        $this->kosong();
        $baris = [];
        for ($i = 1; $i <= 36; $i++) {
            $baris[] = ['X-1', "Murid Nomor $i", (string) (2600 + $i), sprintf('00%08d', $i), $i % 2 ? 'L' : 'P', '21/05/2010', 'Islam'];
        }
        $file = $this->excel(['Kelas', 'Nama lengkap', 'NIS', 'NISN', 'L/P', 'Tanggal lahir', 'Agama'], $baris);
        $this->post('/impor/murid', ['tahun' => self::TAHUN, 'file' => $file])->assertRedirect('/impor/murid/tinjau');
        $this->assertSame(0, Murid::count());
        $this->assertStringNotContainsString('Murid Nomor', (string) Cache::get('impor-'.$this->admin->id), 'simpanan sementara terenkripsi');
        $this->get('/impor/murid/tinjau')->assertOk()->assertSee('36 murid baru')->assertSee('Kelas baru');
        $this->post('/impor/murid/simpan', ['kurikulum' => 'merdeka'])->assertRedirect();
        $k = Kelas::sole();
        $this->assertSame([36, 11, 'X-1'], [$k->anggotaPada(1)->count(), $k->mapel()->count(), $k->nama]);
        $this->assertSame(3, $k->mapel()->where('nama', 'Matematika')->first()->tujuan()->where('semester', 1)->count());
        $this->assertSame('0000000007', Murid::where('nama', 'Murid Nomor 7')->value('nisn'));

        /* file yang sama diimpor lagi: diperbarui, tidak ganda, dan sel kosong tidak menghapus data */
        $baris[0] = ['X-1', 'Murid Nomor 1', '', '0000000001', '', '', 'Kristen'];
        $this->post('/impor/murid', ['tahun' => self::TAHUN, 'file' => $this->excel(['Kelas', 'Nama lengkap', 'NIS', 'NISN', 'L/P', 'Tanggal lahir', 'Agama'], $baris)]);
        $this->post('/impor/murid/simpan');
        $this->assertSame([36, 36, 1], [Murid::count(), AnggotaKelas::count(), Kelas::count()]);
        $m = Murid::where('nisn', '0000000001')->first();
        $this->assertSame(['2601', 'L', 'Kristen'], [$m->nis, $m->jenis_kelamin, $m->agama]);

        /* unduhan data kelas bisa diimpor lagi tanpa perubahan */
        $isi = $this->get("/format/murid/$k->id")->assertOk()->getContent();
        $f = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($f, $isi);
        $r = ImporMurid::rencana(Baca::berkas($f), self::TAHUN, $k);
        $this->assertSame([0, 36, [], []], [$r['baru'], $r['ubah'], $r['tolak'], $r['periksa']]);
        $this->get('/susun')->assertOk()->assertSee('11 mapel belum ada');
    }

    public function test_impor_menolak_data_yang_bertabrakan(): void
    {
        $this->contoh();
        $a = Murid::whereHas('anggota.kelas', fn ($q) => $q->where('nama', 'X-1'))->whereNotNull('nisn')->first();
        $j = ['Kelas', 'Nama', 'NISN'];
        $buku = function ($b) use ($j) {
            $f = $this->excel($j, $b);

            return Baca::berkas($f->getRealPath());
        };
        $r = ImporMurid::rencana($buku([['X-2', $a->nama, $a->nisn], ['X-1', 'Zulkifli Qodir', $a->nisn], ['X-2', 'Baru Sekali', '9999999999'], ['XII-9', 'Kelas Baru', '']]), self::TAHUN);
        $this->assertStringContainsString('sudah ada di kelas X-1', $r['tolak'][0]);
        $this->assertStringContainsString('tertulis dua kali', $r['tolak'][1]);
        $r = ImporMurid::rencana($buku([['X-1', 'Zulkifli Qodir', $a->nisn]]), self::TAHUN);
        $this->assertStringContainsString("sudah dipakai $a->nama, tapi di file tertulis Zulkifli Qodir", $r['tolak'][0]);
        $r = ImporMurid::rencana($buku([['XII-9', 'Kelas Baru', '']]), self::TAHUN);
        $this->assertNull($r['kelas'][0]['id']);
        foreach (['bukan excel', '', "PK\x03\x04rusak"] as $x) {
            $this->from('/impor/murid')->post('/impor/murid', ['tahun' => self::TAHUN, 'file' => UploadedFile::fake()->createWithContent('a.xlsx', $x)])->assertSessionHasErrors('file');
        }
        $this->post('/impor/murid', ['tahun' => self::TAHUN, 'file' => $this->excel(['Kolom A', 'Kolom B'], [['1', '2']])])->assertSessionHasErrors('file');
    }

    public function test_impor_guru_membuat_akun_dan_wali_kelas(): void
    {
        $this->contoh();
        Kelas::where('nama', 'X-1')->update(['wali_id' => null]);
        $ada = Pengguna::where('admin', false)->value('nama');
        $this->post('/impor/guru', ['file' => $this->excel(['Nama lengkap dan gelar', 'NIP', 'Wali kelas'], [['Drs. Rangga Wijaya Kusuma, M.Pd.', '196501011990031001', 'X-1'], [$ada, '', ''], ['Sri Ayu, S.Pd.', '', 'XII-99']])])->assertRedirect('/impor/guru/tinjau');
        $this->get('/impor/guru/tinjau')->assertOk()->assertSee('Periksa 2 guru')->assertSee('XII-99 belum ada');
        $this->post('/impor/guru/simpan')->assertRedirect('/akun');
        $g = Pengguna::where('nama_pengguna', 'rangga.wijaya')->firstOrFail();
        $this->assertSame($g->id, Kelas::where('nama', 'X-1')->value('wali_id'));
        $s = session('daftarSandi')[0]['sandi'];
        $this->assertTrue(Hash::check($s, $g->kata_sandi) && $g->wajib_ganti_sandi && ! $g->admin);
        $this->get('/akun')->assertSee($s);
        $this->get('/akun')->assertDontSee($s);
    }

    public function test_selain_admin_ditolak_di_semua_alamat_pengelolaan(): void
    {
        $this->contoh();
        $k = Kelas::where('nama', 'X-1')->first();
        $ganti = ['{kelas}' => $k->id, '{kelas?}' => $k->id, '{mapel}' => $k->mapel()->value('id'), '{mapel:id}' => $k->mapel()->value('id'), '{murid}' => $k->anggota()->value('murid_id'), '{anggota}' => $k->anggota()->value('id'), '{anggota:id}' => $k->anggota()->value('id'), '{pengguna}' => $this->admin->id, '{jenis}' => 'murid'];
        $n = 0;
        foreach (Route::getRoutes() as $r) {
            if (! in_array('can:admin', $r->gatherMiddleware(), true)) {
                continue;
            }
            $u = '/'.strtr($r->uri(), $ganti);
            foreach ([$k->wali, Pengguna::find(Mapel::where('kelas_id', $k->id)->where('guru_id', '!=', $k->wali_id)->value('guru_id'))] as $p) {
                foreach (array_diff($r->methods(), ['HEAD']) as $m) {
                    $this->flushSession()->actingAs($p)->call($m, $u)->assertForbidden();
                    $n++;
                }
            }
        }
        $this->assertGreaterThan(80, $n);
    }

    public function test_data_sekolah_dan_kepala_sekolah(): void
    {
        $this->contoh();
        $this->get('/sekolah')->assertOk();
        $this->post('/sekolah', ['nama' => 'SMA Baru', 'npsn' => '123', 'kurikulum' => 'merdeka', 'logo' => UploadedFile::fake()->image('l.png', 600, 300)])->assertSessionHasNoErrors();
        $s = Sekolah::first();
        $this->assertSame(['SMA Baru', '123'], [$s->nama, $s->npsn]);
        $this->assertSame([256, 128], array_slice(getimagesizefromstring(base64_decode(substr($s->logo, 22))), 0, 2));
        $this->post('/sekolah', ['nama' => 'SMA Baru', 'kurikulum' => 'merdeka']);
        $this->assertNotNull(Sekolah::first()->logo, 'logo tetap ada bila tidak diganti');
        $this->post('/sekolah/kepala', ['kepala' => [['nama' => 'Baru', 'nip' => '1', 'mulai' => '2024-12-20'], ['nama' => 'Lama', 'nip' => '', 'mulai' => ''], ['nama' => '']]])->assertSessionHasNoErrors();
        $this->assertSame(['Baru', 'Lama'], KepalaSekolah::orderByDesc('mulai')->pluck('nama')->all());
        $this->post('/sekolah/kepala', ['kepala' => [['nama' => 'A', 'mulai' => '2024-12-20'], ['nama' => 'B', 'mulai' => '2024-12-20']]])->assertSessionHasErrors('kepala');
        $this->assertSame(2, KepalaSekolah::count());
    }

    private function isianAturan(array $ubah = []): array
    {
        $a = Sekolah::first()->aturanNilai();
        $x = ['batas' => $a->batas, 'kurtilas' => $a->kurtilas, 'potong' => ['s' => 0, 'i' => 1, 'a' => 5], 'bobot' => ['hadir' => ['b' => 10]], 'pakai' => [], 'wali_isi' => 1, 'ekstrakurikuler' => "Pramuka\n\nPaskibra\nPramuka"];
        foreach (['merdeka', 'pengetahuan'] as $g) {
            foreach ($a->$g as $j => $v) {
                $x['bobot'][$g][$j] = $v['b'];
                $x['pakai'][$g][$j] = $v['p'] ? 1 : 0;
            }
        }

        return array_replace_recursive($x, $ubah);
    }

    public function test_aturan_nilai_diperiksa_dan_rapor_terkunci_tidak_berubah(): void
    {
        $this->contoh();
        $this->post('/sekolah/aturan', $this->isianAturan())->assertSessionHasNoErrors()->assertSessionHas('pesan', 'Aturan nilai disimpan.');
        $this->assertSame(['Pramuka', 'Paskibra'], Sekolah::first()->aturan['lain']['ekstrakurikuler']);
        $this->post('/sekolah/aturan', $this->isianAturan(['batas' => ['baik' => 95]]))->assertSessionHasErrors('batas.sb');
        $this->post('/sekolah/aturan', $this->isianAturan(['bobot' => ['merdeka' => ['tp' => 0, 'sts' => 0, 'sas' => 0]]]))->assertSessionHasErrors('bobot.merdeka');
        $kunci = Kelas::where('nama', 'XI-1')->first();
        $buka = Kelas::where('nama', 'X-1')->first();
        $ambil = fn ($k) => Nilai::whereIn('mapel_id', $k->mapel()->pluck('id'))->where('semester', 1)->orderBy('id')->pluck('akhir', 'id')->all();
        [$a, $b] = [$ambil($kunci), $ambil($buka)];
        /* hanya PAS yang dihitung, jadi nilai akhir harus sama dengan PAS */
        $this->post('/sekolah/aturan', $this->isianAturan(['pakai' => ['merdeka' => ['tp' => 0, 'sts' => 0, 'sas' => 1]]]))->assertSessionHasNoErrors();
        $this->assertSame($a, $ambil($kunci));
        $this->assertNotSame($b, $ambil($buka));
        foreach (Nilai::whereIn('mapel_id', $buka->mapel()->pluck('id'))->where('semester', 1)->whereNotNull('pas')->get() as $n) {
            $this->assertEquals(round($n->pas), $n->akhir);
        }
    }

    public function test_ujian_sekolah(): void
    {
        $this->contoh();
        $this->post('/sekolah/ujian', ['ujian' => ['baru' => ['nama' => 'Hafalan', 'pengisi' => 'guru', 'cakupan' => 'umum', 'bobot' => 10, 'dihitung' => 1]]])->assertSessionHasNoErrors();
        $u = Ujian::where('nama', 'Hafalan')->firstOrFail();
        $this->assertSame(['wali', true], [$u->pengisi, $u->dihitung]);
        $this->post('/sekolah/ujian', ['ujian' => [$u->id => ['nama' => 'Hafalan', 'pengisi' => 'wali', 'cakupan' => 'umum', 'bobot' => 10, 'hapus' => 1]]])->assertSessionHasNoErrors();
        $this->assertNull(Ujian::find($u->id));
        if ($t = \App\Models\NilaiUjian::first()) {
            $x = Ujian::find($t->ujian_id);
            $this->post('/sekolah/ujian', ['ujian' => [$x->id => ['nama' => $x->nama, 'pengisi' => 'wali', 'cakupan' => $x->cakupan, 'bobot' => 10, 'hapus' => 1]]])->assertSessionHasErrors('ujian');
        }
    }

    public function test_kelas_mapel_dan_pengajar(): void
    {
        $this->contoh();
        $this->post('/susun', ['tahun_ajaran' => '2026/2028', 'nama' => 'X-3', 'kurikulum' => 'merdeka'])->assertSessionHasErrors('tahun_ajaran');
        $this->post('/susun', ['tahun_ajaran' => self::TAHUN, 'nama' => 'Kelas A', 'kurikulum' => 'merdeka'])->assertSessionHasErrors('nama');
        $this->post('/susun', ['tahun_ajaran' => self::TAHUN, 'nama' => 'X-1', 'kurikulum' => 'merdeka'])->assertSessionHasErrors('nama');
        $guru = Pengguna::where('nama_pengguna', 'mtk')->first();
        $this->post('/susun', ['tahun_ajaran' => self::TAHUN, 'nama' => 'X-3', 'kurikulum' => 'merdeka', 'wali_id' => $guru->id])->assertSessionHasNoErrors();
        $k = Kelas::where('nama', 'X-3')->first();
        $this->get("/kelas/$k->id/susun")->assertOk();
        $this->get("/kelas/$k->id/ubah")->assertOk();
        $isi = $k->mapel()->get()->mapWithKeys(fn ($m) => [$m->id => ['nama' => $m->nama, 'kelompok' => $m->kelompok, 'guru_id' => $guru->id]])->all();
        $this->post("/kelas/$k->id/susun", ['mapel' => $isi])->assertSessionHasNoErrors();
        $this->assertSame(0, $k->mapel()->whereNull('guru_id')->count());
        $this->post("/kelas/$k->id/tambah-mapel", ['lain' => 'Tahfidz'])->assertSessionHasNoErrors();
        $this->post("/kelas/$k->id/tambah-mapel", ['lain' => 'tahfidz'])->assertSessionHasErrors('nama');
        $t = $k->mapel()->where('nama', 'Tahfidz')->first();
        $this->post("/kelas/$k->id/hapus-mapel/$t->id")->assertSessionHasNoErrors();
        $x1 = Kelas::where('nama', 'X-1')->first();
        $this->post("/kelas/$x1->id/hapus-mapel/".$x1->mapel()->value('id'))->assertSessionHasErrors('mapel');
        $this->post("/kelas/$k->id/hapus-mapel/".$x1->mapel()->value('id'))->assertNotFound();
        $this->post("/kelas/$x1->id/hapus")->assertSessionHasErrors('kelas');
        $this->post("/kelas/$k->id/hapus")->assertSessionHasNoErrors();
        $this->assertNull(Kelas::find($k->id));
    }

    public function test_ganti_kurikulum_bisa_dikembalikan(): void
    {
        $this->contoh();
        $k = Kelas::where('nama', 'X-1')->first();
        $mtk = fn () => Nilai::where('mapel_id', Kelas::find($k->id)->mapel()->where('nama', 'like', 'Matematika%')->value('id'))->where('semester', 1)->orderBy('anggota_id')->pluck('akhir')->all();
        $asal = $mtk();
        $jumlah = Nilai::count();
        $isi = ['nama' => 'X-1', 'wali_id' => $k->wali_id, 'jurusan' => 'IPA'];
        $this->post("/kelas/$k->id/ubah", $isi + ['kurikulum' => 'k13'])->assertSessionHasNoErrors();
        $this->assertSame('Matematika (Wajib)', $k->fresh()->mapel()->where('nama', 'like', 'Matematika%')->value('nama'));
        $this->assertSame($asal, $mtk());
        $this->post("/kelas/$k->id/ubah", ['jurusan' => ''] + $isi + ['kurikulum' => 'merdeka']);
        $this->assertSame($asal, $mtk());
        $this->assertGreaterThan($jumlah, Nilai::count());
        $t = Kelas::where('nama', 'XI-1')->first();
        $this->post("/kelas/$t->id/ubah", ['nama' => 'XI-1', 'kurikulum' => 'k13', 'jurusan' => 'IPA'])->assertSessionHasErrors('kurikulum');
    }

    public function test_pindah_kelas_mulai_semester_2_menyisakan_semester_1(): void
    {
        $this->contoh();
        StatusRapor::query()->update(['status' => 'draf']);
        \App\Models\KirimanNilai::query()->delete();
        $dari = Kelas::where('nama', 'X-1')->first();
        $ke = Kelas::where('nama', 'X-2')->first();
        $a = $dari->anggota()->first();
        $mtk = $dari->mapel()->where('nama', 'Matematika')->first();
        $n1 = Nilai::with('tp')->where(['anggota_id' => $a->id, 'mapel_id' => $mtk->id, 'semester' => 1])->first();
        $n2 = Nilai::updateOrCreate(['anggota_id' => $a->id, 'mapel_id' => $mtk->id, 'semester' => 2], ['akhir' => 91, 'pas' => 90]);
        $n2->tp()->delete();
        $tp = $mtk->tujuan()->where('semester', 2)->first();
        NilaiTp::create(['nilai_id' => $n2->id, 'tujuan_pembelajaran_id' => $tp->id, 'angka' => 88]);
        Rapor::updateOrCreate(['anggota_id' => $a->id, 'semester' => 2], ['sakit' => 3, 'catatan' => 'Semester dua']);
        $m = $a->murid;
        $this->post("/murid/$m->id/pindah/$a->id", ['ke' => $ke->id, 'mulai' => 2])->assertSessionHasNoErrors();
        $b = AnggotaKelas::where(['kelas_id' => $ke->id, 'murid_id' => $m->id])->firstOrFail();
        $this->assertSame([1, 1, 2, 2], [$a->fresh()->dari_semester, $a->fresh()->sampai_semester, $b->dari_semester, $b->sampai_semester]);
        $this->assertSame($n1->akhir, $n1->fresh()->akhir);
        $this->assertSame($a->id, $n1->fresh()->anggota_id);
        $x = $n2->fresh();
        $this->assertSame([$b->id, 'X-2', 91.0], [$x->anggota_id, $x->mapel->kelas->nama, $x->akhir]);
        $this->assertSame($tp->isi, \App\Models\TujuanPembelajaran::find($x->tp()->value('tujuan_pembelajaran_id'))->isi);
        $this->assertSame('Semester dua', $b->rapor()->where('semester', 2)->value('catatan'));
        $this->assertFalse($dari->anggotaPada(2)->where('murid_id', $m->id)->exists());
        $this->get("/kelas/$dari->id?semester=1")->assertSee($m->nama);
        $this->get("/kelas/$dari->id?semester=2")->assertDontSee($m->nama);
        $this->get("/murid/$m->id")->assertOk()->assertSee('X-2');

        /* dikembalikan: baris lama dipakai lagi, tidak ada yang ganda */
        $this->post("/murid/$m->id/pindah/$b->id", ['ke' => $dari->id, 'mulai' => 2])->assertSessionHasNoErrors();
        $this->assertSame([1, 2], [$a->fresh()->dari_semester, $a->fresh()->sampai_semester]);
        $this->assertNull(AnggotaKelas::find($b->id));
        $this->assertSame($a->id, $n2->fresh()->anggota_id);

        $this->post("/murid/$m->id/pindah/$a->id", ['ke' => Kelas::where('nama', 'XI-1')->value('id'), 'mulai' => 2])->assertSessionHasErrors('ke');
        StatusRapor::where(['kelas_id' => $ke->id, 'semester' => 2])->update(['status' => 'dikunci']);
        $this->post("/murid/$m->id/pindah/$a->id", ['ke' => $ke->id, 'mulai' => 2])->assertSessionHasErrors('ke');
        $jumlah = Nilai::count();
        $this->post("/murid/$m->id/pindah/$a->id", ['ke' => 'keluar', 'mulai' => 2])->assertSessionHasNoErrors();
        $this->assertSame([1, $jumlah], [$a->fresh()->sampai_semester, Nilai::count()]);
        $this->post("/murid/$m->id/hapus")->assertSessionHasErrors('murid');
    }

    public function test_kenaikan_kelas_tidak_mengubah_tahun_lama(): void
    {
        $this->contoh();
        $k = Kelas::where('nama', 'X-1')->first();
        $sebelum = [Nilai::orderBy('id')->get()->toJson(), $k->anggota()->pluck('murid_id')->all()];
        $ids = $k->anggota()->pluck('id');
        $p = $ids->mapWithKeys(fn ($i, $n) => [$i => $n === 0 ? 'tinggal' : ($n === 1 ? 'lewat' : 'naik')])->all();
        $this->get('/kenaikan')->assertOk()->assertSee('2027/2028');
        $this->get("/kenaikan/$k->id")->assertOk()->assertSee('value="XI-1"', false);
        $this->post("/kenaikan/$k->id", ['putusan' => $p, 'kelas_naik' => 'XII-1', 'kelas_tinggal' => 'X-1'])->assertSessionHasErrors('kelas_naik');
        $this->assertSame(0, Kelas::where('tahun_ajaran', '2027/2028')->count(), 'gagal berarti tidak ada yang tersimpan');
        $this->post("/kenaikan/$k->id", ['putusan' => $p, 'kelas_naik' => 'XI-1', 'kelas_tinggal' => 'X-1'])->assertSessionHasNoErrors();
        $xi = Kelas::where(['tahun_ajaran' => '2027/2028', 'nama' => 'XI-1'])->firstOrFail();
        $this->assertSame([$ids->count() - 2, 1], [$xi->anggota()->count(), Kelas::where(['tahun_ajaran' => '2027/2028', 'nama' => 'X-1'])->first()->anggota()->count()]);
        $lama = Kelas::where(['tahun_ajaran' => self::TAHUN, 'nama' => 'XI-1'])->first();
        $this->assertSame($lama->mapel()->pluck('guru_id', 'nama')->all(), $xi->mapel()->pluck('guru_id', 'nama')->all(), 'pengajar disalin');
        $this->assertNull($xi->wali_id);
        $this->post("/kenaikan/$k->id", ['putusan' => $p, 'kelas_naik' => 'XI-1', 'kelas_tinggal' => 'X-1']);
        $this->assertSame($ids->count() - 2, $xi->anggota()->count(), 'diproses ulang tidak membuat ganda');
        $this->assertSame($sebelum, [Nilai::orderBy('id')->get()->toJson(), $k->anggota()->pluck('murid_id')->all()]);
    }

    public function test_tujuan_pembelajaran_diubah_pengajar_saja(): void
    {
        $this->contoh();
        StatusRapor::query()->update(['status' => 'draf']);
        \App\Models\KirimanNilai::query()->delete();
        $x1 = Kelas::where('nama', 'X-1')->first();
        $m = $x1->mapel()->where('nama', 'Matematika')->first();
        $guru = Pengguna::find($m->guru_id);
        $lain = Pengguna::where('admin', false)->whereNotIn('id', [$guru->id, $x1->wali_id])->first();
        $u = "/kelas/$x1->id/mapel/$m->id/tp";
        $tp = $m->tujuan()->where('semester', 1)->get();
        $isi = $tp->pluck('isi', 'id')->all();
        $this->flushSession()->actingAs($lain)->get($u)->assertForbidden();
        $this->post($u, ['semester' => 1, 'tp' => $isi])->assertForbidden();
        $this->flushSession()->actingAs($guru)->get($u)->assertOk();
        $jumlah = NilaiTp::whereIn('tujuan_pembelajaran_id', $tp->pluck('id'))->count();
        $this->assertGreaterThan(0, $jumlah);
        $this->post($u, ['semester' => 1, 'tp' => [$tp[0]->id => 'kalimat baru.'] + $isi + ['b1' => 'tambahan']])->assertSessionHasNoErrors();
        $this->assertSame('kalimat baru', $tp[0]->fresh()->isi);
        $this->assertSame($jumlah, NilaiTp::whereIn('tujuan_pembelajaran_id', $tp->pluck('id'))->count(), 'nilai TP tetap menempel');
        $this->post($u, ['semester' => 1, 'tp' => [$tp[0]->id => ''] + $isi])->assertSessionHasErrors('tp');
        $x2 = Kelas::where('nama', 'X-2')->first()->mapel()->where('nama', 'Matematika')->first();
        NilaiTp::whereIn('tujuan_pembelajaran_id', $x2->tujuan()->pluck('id'))->delete();
        $this->post($u, ['semester' => 2, 'tp' => ['b1' => 'satu', 'b2' => 'dua'] + $m->tujuan()->where('semester', 2)->pluck('isi', 'id')->all(), 'salin' => [$x2->id]])->assertSessionHasNoErrors();
        $this->assertContains('satu', $x2->tujuan()->where('semester', 2)->pluck('isi')->all());
        \App\Models\KirimanNilai::create(['mapel_id' => $m->id, 'semester' => 1, 'dikirim_pada' => now()]);
        $this->post($u, ['semester' => 1, 'tp' => ['b1' => 'x']])->assertForbidden();
    }

    public function test_mapel_pilihan_diatur_wali_kelas(): void
    {
        $this->contoh();
        $k = Kelas::where('nama', 'XI-2')->first();
        $this->flushSession()->actingAs($k->wali)->get("/kelas/$k->id/pilihan")->assertOk();
        $a = $k->anggota()->first();
        Nilai::where('anggota_id', $a->id)->delete();
        MapelPilihan::where('anggota_id', $a->id)->delete();
        $m = $k->mapel()->where('kelompok', 'pilihan')->pluck('id');
        $asing = Kelas::where('nama', 'XI-1')->first()->mapel()->where('kelompok', 'pilihan')->value('id');
        $semua = MapelPilihan::where('semester', 1)->whereIn('anggota_id', $k->anggota()->pluck('id'))->get()->groupBy('anggota_id')->map(fn ($x) => $x->pluck('mapel_id')->all())->all();
        $this->post("/kelas/$k->id/pilihan", ['semester' => 1, 'pilih' => [$a->id => [$m[0], $m[1], $asing]] + $semua])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$m[0], $m[1]], MapelPilihan::where(['anggota_id' => $a->id, 'semester' => 1])->pluck('mapel_id')->all());
        $this->assertSame(2, MapelPilihan::where(['anggota_id' => $a->id, 'semester' => 2])->count(), 'semester 2 ikut semester 1');
        $this->post("/kelas/$k->id/pilihan", ['semester' => 1, 'pilih' => []])->assertSessionHasErrors('pilih');
        $lain = Kelas::where('nama', 'XI-1')->first();
        $this->post("/kelas/$lain->id/pilihan", ['semester' => 2, 'pilih' => []])->assertForbidden();
    }

    public function test_murid_dan_foto(): void
    {
        $this->contoh();
        $k = Kelas::where('nama', 'XII-2')->first();
        $this->get('/murid')->assertOk();
        $this->get('/murid/baru')->assertOk();
        $this->get('/murid?kelas=tanpa')->assertOk();
        $pakai = Murid::whereNotNull('nisn')->value('nisn');
        $this->post('/murid', ['nama' => 'Murid Baru', 'nisn' => $pakai, 'kelas_id' => $k->id])->assertSessionHasErrors('nisn');
        $this->post('/murid', ['nama' => 'Murid Baru', 'nisn' => '1234567890', 'kelas_id' => $k->id, 'tanggal_lahir' => '2010-05-21'])->assertSessionHasNoErrors();
        $m = Murid::where('nisn', '1234567890')->first();
        $this->assertTrue($k->anggotaPada(2)->where('murid_id', $m->id)->exists());
        $foto = fn () => UploadedFile::fake()->image('x.jpg', 600, 900);
        $this->postJson("/kelas/$k->id/foto", ['nama' => 'IMG 1234567890.jpg', 'foto' => $foto()])->assertOk()->assertJson(['murid' => 'Murid Baru']);
        $this->assertSame([240, 320], array_slice(getimagesizefromstring(base64_decode(substr($m->fresh()->foto, 23))), 0, 2));
        $this->postJson("/kelas/$k->id/foto", ['nama' => 'murid baru.png', 'foto' => $foto()])->assertOk();
        $this->postJson("/kelas/$k->id/foto", ['nama' => 'liburan.jpg', 'foto' => $foto()])->assertStatus(422);
        $this->get("/murid?cari=Murid+Ba")->assertSee('Murid Baru');
        $this->post("/murid/$m->id/hapus")->assertSessionHasNoErrors();
        $this->assertNull(Murid::find($m->id));
        $this->assertStringNotContainsString('data:image', CatatanPerubahan::all()->toJson());
    }

    public function test_nama_kelas(): void
    {
        $this->assertSame(['10A', '10A', '10A', '111', '12IPA1'], array_map(NamaKelas::kunci(...), ['X A', 'x-a', 'Kelas 10 A', 'XI-1', 'XII IPA 1']));
        $this->assertSame(['XI-1', 'XII IPS', '11 A', 'XII-1'], [NamaKelas::naik('X-1', 10), NamaKelas::naik('XI IPS', 11), NamaKelas::naik('10 A', 10), NamaKelas::naik('XII-1', 12)]);
        $this->assertNull(NamaKelas::kenali('Alumni'));
        $this->assertSame(['X-2', 'X-10', 'XI-1'], Kelas::urut(collect([['X-10', 10], ['XI-1', 11], ['X-2', 10]])->map(fn ($x) => new Kelas(['nama' => $x[0], 'tingkat' => $x[1]])))->pluck('nama')->all());
        $this->assertSame(['siti.rahmawati', 'rangga.wijaya', 'abd'], array_map(Pengguna::namaBaru(...), ['Siti Rahmawati, S.Pd.', 'Drs. H. Rangga Wijaya K, M.Pd', 'Abd']));
        foreach ([10, 11, 12] as $t) {
            $this->assertNotEmpty(SusunKelas::buat(self::TAHUN, NamaKelas::ROMAWI[$t].'-9', $t, 'merdeka')->mapel()->count());
        }
    }
}
