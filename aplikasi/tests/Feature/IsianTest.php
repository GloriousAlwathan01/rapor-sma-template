<?php

namespace Tests\Feature;

use App\Models\AnggotaKelas;
use App\Models\CatatanPerubahan;
use App\Models\Kelas;
use App\Models\KirimanNilai;
use App\Models\Mapel;
use App\Models\Murid;
use App\Models\Nilai;
use App\Models\NilaiUjian;
use App\Models\Pengguna;
use App\Models\Rapor;
use App\Models\Sekolah;
use App\Models\StatusRapor;
use App\Models\TujuanPembelajaran;
use App\Models\Ujian;
use App\Rapor\Deskripsi;
use App\Rapor\Excel\Baca;
use App\Rapor\Excel\Tulis;
use App\Rapor\Lembar;
use App\Rapor\PindahData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class IsianTest extends TestCase
{
    use RefreshDatabase;

    private Kelas $k;

    private Mapel $mtk;

    private AnggotaKelas $a;

    private Pengguna $guru;

    protected function setUp(): void
    {
        parent::setUp();
        $f = sys_get_temp_dir().'/rapor-'.bin2hex(random_bytes(4));
        touch($f);
        config(['rapor.penanda' => $f]);
        $this->travelTo('2026-12-17 10:00');
        app(PindahData::class)->jalankan(json_decode(file_get_contents(database_path('data/contoh.json')), true), 'sandi-contoh-1');
        Pengguna::query()->update(['wajib_ganti_sandi' => false]);
        $this->k = Kelas::where('nama', 'X-1')->first();
        StatusRapor::where('kelas_id', $this->k->id)->update(['status' => 'draf']);
        KirimanNilai::whereIn('mapel_id', $this->k->mapel()->pluck('id'))->delete();
        $this->mtk = $this->k->mapel()->where('nama', 'Matematika')->first();
        $this->guru = Pengguna::find($this->mtk->guru_id);
        $this->a = $this->k->anggota()->first();
        Nilai::where('anggota_id', $this->a->id)->where('mapel_id', $this->mtk->id)->delete();
    }

    private function sebagai(Pengguna $p): static
    {
        return $this->flushSession()->actingAs($p);
    }

    private function kirim(array $ubah, int $s = 1, ?Kelas $k = null)
    {
        $k ??= $this->k;

        return $this->postJson("/kelas/$k->id/simpan", ['semester' => $s, 'ubah' => array_map(fn ($x) => $x + ['a' => $this->a->id, 'm' => $this->mtk->id, 'd' => null], $ubah)])->assertOk();
    }

    private function wali(array $ubah, int $s = 1)
    {
        return $this->kirim(array_map(fn ($x) => $x + ['m' => null], $ubah), $s);
    }

    public function test_nilai_tersimpan_dan_langsung_dihitung(): void
    {
        $tp = $this->mtk->tujuan()->where('semester', 1)->pluck('id');
        $r = $this->sebagai($this->guru)->kirim([['id' => 'x', 'k' => "tp:$tp[0]", 'v' => 90], ['k' => "tp:$tp[1]", 'v' => '70'], ['k' => 'pts', 'v' => 80], ['k' => 'pas', 'v' => '84,6']])->json();
        $this->assertSame(['ok', 'ok', 'ok', 'ok'], array_column($r['hasil'], 'status'));
        $this->assertEquals(85, $r['hasil'][3]['v'], 'Kurikulum Merdeka memakai angka bulat');
        /* TP (90+70)/2 = 80 bobot 60, PTS 80 bobot 20, PAS 85 bobot 40: 9800/120 = 81,67 */
        $i = $r['murid'][$this->a->id]['mapel'][$this->mtk->id];
        $this->assertEquals(82, $i['akhir']['v']);
        $this->assertTrue($i['akhir']['kunci']);
        $this->assertStringContainsString('Mencapai kompetensi dengan baik', $i['akhir']['oto']);
        $n = Nilai::where(['anggota_id' => $this->a->id, 'mapel_id' => $this->mtk->id, 'semester' => 1])->first();
        $this->assertEquals([82, $this->guru->id], [$n->akhir, $n->diubah_oleh]);
        /* nilai akhir tidak bisa diketik selama ada rincian, dan kosong lagi setelah rinciannya dikosongkan */
        $this->assertSame('tolak', $this->kirim([['k' => 'akhir', 'v' => 99, 'd' => 82]])->json('hasil.0.status'));
        $this->kirim([['k' => "tp:$tp[0]", 'v' => null, 'd' => 90], ['k' => "tp:$tp[1]", 'v' => '', 'd' => 70], ['k' => 'pts', 'v' => null, 'd' => 80], ['k' => 'pas', 'v' => null, 'd' => 85]]);
        $this->assertNull($n->fresh()->akhir);
        $this->assertSame('ok', $this->kirim([['k' => 'akhir', 'v' => 77]])->json('hasil.0.status'));
        $this->assertEquals(77, $n->fresh()->akhir);
    }

    public function test_dua_orang_mengubah_isian_yang_sama(): void
    {
        $this->sebagai($this->guru)->kirim([['k' => 'pts', 'v' => 80]]);
        $wali = $this->k->wali;
        $r = $this->sebagai($wali)->kirim([['k' => 'pts', 'v' => 60], ['k' => 'pas', 'v' => 70]])->json('hasil');
        $this->assertSame(['bentrok', 'ok'], array_column($r, 'status'), 'hanya kotak yang sama yang bentrok');
        $this->assertEquals([80, $this->guru->nama, '10.00'], [$r[0]['kini'], $r[0]['oleh'], $r[0]['waktu']]);
        $n = Nilai::where(['anggota_id' => $this->a->id, 'mapel_id' => $this->mtk->id, 'semester' => 1])->first();
        $this->assertEquals(80, $n->pts, 'isian orang pertama tidak tertimpa');
        $this->assertSame('ok', $this->kirim([['k' => 'pts', 'v' => 60, 'd' => 80]])->json('hasil.0.status'), 'setelah memilih isian sendiri');
        $this->assertEquals(60, $n->fresh()->pts);
        /* kiriman ulang setelah jawaban server hilang di jalan tidak dianggap bentrok */
        $this->assertSame('ok', $this->kirim([['k' => 'pts', 'v' => 60, 'd' => 80]])->json('hasil.0.status'));
    }

    public function test_hak_isi_diperiksa_untuk_setiap_isian(): void
    {
        $lain = $this->k->mapel()->where('guru_id', '!=', $this->guru->id)->whereNotNull('guru_id')->first();
        $tolak = fn ($r) => array_column($r->json('hasil'), 'status');
        $this->assertSame(['tolak', 'tolak', 'tolak'], $tolak($this->sebagai($this->guru)->kirim([['m' => $lain->id, 'k' => 'pts', 'v' => 1], ['m' => null, 'k' => 'catatan', 'v' => 'x'], ['m' => null, 'k' => 'sakit', 'v' => 1]])));
        $x2 = Kelas::where('nama', 'X-2')->first();
        $this->assertSame(['tolak'], $tolak($this->kirim([['a' => $x2->anggota()->value('id'), 'k' => 'pts', 'v' => 1]])), 'murid kelas lain');
        $this->assertSame(['tolak'], $tolak($this->kirim([['m' => $x2->mapel()->value('id'), 'k' => 'pts', 'v' => 1]])), 'mapel kelas lain');
        $admin = Pengguna::where('admin', true)->first();
        $this->assertSame(['tolak', 'tolak'], $tolak($this->sebagai($admin)->kirim([['k' => 'pts', 'v' => 1], ['m' => null, 'k' => 'catatan', 'v' => 'x']])), 'admin mengelola, tidak mengisi');
        $asing = Pengguna::where('admin', false)->whereNotIn('id', $this->k->mapel()->pluck('guru_id')->push($this->k->wali_id)->filter())->first() ?? Pengguna::create(['nama' => 'Baru', 'nama_pengguna' => 'baru', 'kata_sandi' => 'x', 'wajib_ganti_sandi' => false]);
        $this->sebagai($asing)->postJson("/kelas/{$this->k->id}/simpan", ['semester' => 1, 'ubah' => [['a' => $this->a->id, 'm' => $this->mtk->id, 'k' => 'pts', 'v' => 1]]])->assertForbidden();
        /* wali kelas tidak bisa mengisi nilai mapel bila sekolah mematikannya */
        $s = Sekolah::first();
        $s->update(['aturan' => array_replace_recursive($s->aturan, ['lain' => ['wali_isi' => false]])]);
        $this->assertSame(['tolak', 'ok'], $tolak($this->sebagai($this->k->wali)->kirim([['k' => 'pts', 'v' => 1], ['m' => null, 'k' => 'sakit', 'v' => 1, 'd' => Rapor::where(['anggota_id' => $this->a->id, 'semester' => 1])->value('sakit')]])));
        StatusRapor::where(['kelas_id' => $this->k->id, 'semester' => 1])->update(['status' => 'diajukan']);
        $this->assertSame(['tolak'], $tolak($this->sebagai($this->guru)->kirim([['k' => 'pts', 'v' => 1]])));
        $this->assertSame(0, Nilai::where(['anggota_id' => $this->a->id, 'mapel_id' => $this->mtk->id])->count());
    }

    public function test_isian_yang_salah_ditolak(): void
    {
        $this->sebagai($this->k->wali);
        foreach (['101', -1, 'abc', [1], true] as $v) {
            $this->assertSame('tolak', $this->kirim([['k' => 'pts', 'v' => $v]])->json('hasil.0.status'), json_encode($v));
        }
        foreach (['tp:999999', 'ph1', 'kolom_lain', 'anggota_id', 'ujian:999'] as $k) {
            $this->assertSame('tolak', $this->kirim([['k' => $k, 'v' => 1]])->json('hasil.0.status'), $k);
        }
        foreach ([['sakit', 201], ['sakit', 1.5], ['putusan', 'Naik'], ['catatan', str_repeat('a', 2001)], ['ekstrakurikuler', 'x'], ['ekstrakurikuler', array_fill(0, 11, ['nama' => 'a'])]] as [$k, $v]) {
            $this->assertSame('tolak', $this->wali([['k' => $k, 'v' => $v]])->json('hasil.0.status'), $k);
        }
        $this->postJson("/kelas/{$this->k->id}/simpan", ['semester' => 3, 'ubah' => []])->assertUnprocessable();
    }

    public function test_wali_kelas_melengkapi_rapor(): void
    {
        Rapor::where(['anggota_id' => $this->a->id])->delete();
        $d = 'penalaran kritis';
        $r = $this->sebagai($this->k->wali)->wali([
            ['k' => 'sakit', 'v' => 2], ['k' => 'izin', 'v' => 0], ['k' => 'catatan', 'v' => "Baris satu\nbaris dua"],
            ['k' => 'kokurikuler', 'v' => ['baik' => [$d, 'palsu'], 'perlu' => [$d, 'kreativitas'], 'teks' => null, 'tema' => 'Pangan']],
            ['k' => 'ekstrakurikuler', 'v' => [['nama' => 'Pramuka', 'pred' => 'Baik', 'ket' => null], ['nama' => '', 'pred' => 'Baik', 'ket' => null]]],
            ['k' => 'prestasi', 'v' => [['nama' => 'Juara 2', 'ket' => 'Kabupaten']]],
        ])->json();
        $this->assertSame(array_fill(0, 6, 'ok'), array_column($r['hasil'], 'status'));
        $l = Lembar::kelas($this->k, 1, [$this->a->id])->first();
        $this->assertSame([2, 0, null, "Baris satu\nbaris dua"], [$l->rapor->sakit, $l->rapor->izin, $l->rapor->alpa, $l->rapor->catatan]);
        $this->assertSame([[$d], ['kreativitas']], [$l->rapor->kokurikuler['baik'], $l->rapor->kokurikuler['perlu']]);
        $this->assertStringContainsString('pada tema Pangan', $l->kokurikuler());
        $this->assertSame($l->kokurikuler(), $r['murid'][$this->a->id]['wali']['kokurikuler']);
        $this->assertCount(1, $l->rapor->ekstrakurikuler);
        /* dikirim ulang dengan dasar dari jawaban server: urutan kolom dan isian kosong tidak memicu bentrok */
        $v = $r['hasil'][3]['v'];
        $this->assertSame('ok', $this->wali([['k' => 'kokurikuler', 'v' => ['tema' => 'Laut', 'teks' => '', 'perlu' => $v['perlu'], 'baik' => $v['baik']], 'd' => array_reverse($v, true)]])->json('hasil.0.status'));
        $this->assertSame('bentrok', $this->wali([['k' => 'kokurikuler', 'v' => null, 'd' => $v]])->json('hasil.0.status'));
        $this->assertSame('ok', $this->wali([['k' => 'putusan', 'v' => Lembar::pilihanPutusan(10)[0], 'd' => null]], 2)->json('hasil.0.status'));
        $this->wali([['k' => 'catatan', 'v' => '', 'd' => "Baris satu\nbaris dua"]]);
        $this->assertContains('catatan', Lembar::kelas($this->k, 1, [$this->a->id])->first()->kurang());
    }

    public function test_kehadiran_dan_ujian_memengaruhi_nilai_bila_dinyalakan(): void
    {
        Rapor::where('anggota_id', $this->a->id)->delete();
        $s = Sekolah::first();
        $s->update(['aturan' => array_replace_recursive($s->aturan, ['merdeka' => ['tp' => ['p' => false], 'sts' => ['p' => false], 'sas' => ['p' => true, 'b' => 50]], 'hadir' => ['p' => true, 'b' => 50, 's' => 0, 'i' => 0, 'a' => 10]])]);
        Ujian::query()->delete();
        $n = fn () => Nilai::where(['anggota_id' => $this->a->id, 'mapel_id' => $this->mtk->id, 'semester' => 1])->value('akhir');
        $this->sebagai($this->k->wali)->kirim([['k' => 'pas', 'v' => 80]]);
        $this->assertEquals(80, $n());
        $r = $this->wali([['k' => 'alpa', 'v' => 2]])->json("murid.{$this->a->id}.mapel");
        $this->assertEquals(80, $n(), '(80 + 80) / 2');
        $this->wali([['k' => 'alpa', 'v' => 6, 'd' => 2]]);
        $this->assertEquals(60, $n(), '(80 + 40) / 2');
        $this->assertCount(Lembar::kelas($this->k, 1, [$this->a->id])->first()->mapel->count(), $r, 'semua mapel ikut disegarkan di layar');
        $u = Ujian::create(['nama' => 'Hafalan', 'pengisi' => 'wali', 'cakupan' => 'umum', 'dihitung' => true, 'bobot' => 100]);
        $this->wali([['k' => "ujian:$u->id", 'v' => 100]]);
        $this->assertEquals(80, $n(), '(80*50 + 40*50 + 100*100) / 200');
        $g = Ujian::create(['nama' => 'Praktik', 'pengisi' => 'guru', 'cakupan' => 'mapel', 'dihitung' => false, 'bobot' => 10]);
        $this->assertSame('ok', $this->sebagai($this->guru)->kirim([['k' => "ujian:$g->id", 'v' => 50]])->json('hasil.0.status'));
        $this->assertSame('tolak', $this->kirim([['k' => "ujian:$u->id", 'm' => null, 'v' => 50]])->json('hasil.0.status'), 'ujian wali bukan milik guru mapel');
        $this->assertEquals(50, NilaiUjian::where(['ujian_id' => $g->id, 'mapel_id' => $this->mtk->id])->where('anggota_id', $this->a->id)->value('angka'));
        foreach (['', "&ujian=$g->id"] as $q) {
            $this->sebagai($this->k->wali)->get("/kelas/{$this->k->id}/kehadiran?semester=1$q")->assertOk();
        }
        $this->sebagai($this->guru)->get("/kelas/{$this->k->id}/kehadiran")->assertForbidden();
    }

    public function test_tp_khusus_agama_dipakai_murid_beragama_itu(): void
    {
        $m = $this->k->mapel()->where('agama', true)->first();
        $umum = $m->tujuan()->where(['semester' => 1, 'agama' => ''])->first();
        $murid = $this->a->murid;
        $murid->update(['agama' => 'Kristen']);
        Nilai::where(['anggota_id' => $this->a->id, 'mapel_id' => $m->id])->delete();
        $this->sebagai($this->k->wali)->kirim([['m' => $m->id, 'k' => "tp:$umum->id", 'v' => 40]]);
        $khusus = TujuanPembelajaran::create(['mapel_id' => $m->id, 'semester' => 1, 'agama' => 'Kristen', 'urutan' => 0, 'isi' => 'memahami kasih']);
        $this->assertSame('tolak', $this->kirim([['m' => $m->id, 'k' => "tp:$umum->id", 'v' => 50, 'd' => 40]])->json('hasil.0.status'));
        $r = $this->kirim([['m' => $m->id, 'k' => "tp:$khusus->id", 'v' => 95]])->json("murid.{$this->a->id}.mapel.$m->id");
        $this->assertEquals(95, $r['akhir']['v'], 'nilai TP umum tidak ikut dihitung');
        $this->get("/kelas/{$this->k->id}/mapel/$m->id?semester=1")->assertOk()->assertSee('Murid beragama Kristen');
        $this->assertSame('Pendidikan Agama Kristen dan Budi Pekerti', Lembar::namaAgama('Kristen'));
    }

    public function test_deskripsi_manual_dan_tanda_materi(): void
    {
        $tp = $this->mtk->tujuan()->where('semester', 1)->pluck('isi');
        $r = fn ($x) => $x->json("murid.{$this->a->id}.mapel.{$this->mtk->id}.akhir");
        $this->sebagai($this->guru)->kirim([['k' => 'akhir', 'v' => 85]]);
        $o = $r($this->kirim([['k' => 'tanda', 'v' => ['k' => [$tp[1]], 'p' => [$tp[0], 'bukan TP']]]]));
        $this->assertStringContainsString("dalam hal $tp[1]. Perlu peningkatan dalam hal $tp[0]", $o['oto']);
        $o = $r($this->kirim([['k' => 'deskripsi', 'v' => 'Tulisan guru.']]));
        $this->assertSame('Tulisan guru.', $o['manual']);
        $this->assertNull($r($this->kirim([['k' => 'deskripsi', 'v' => null, 'd' => 'Tulisan guru.']]))['manual']);
    }

    public function test_kirim_dan_tarik_nilai(): void
    {
        $u = "/kelas/{$this->k->id}/mapel/{$this->mtk->id}";
        Nilai::where(['mapel_id' => $this->mtk->id, 'semester' => 2])->delete();
        $this->sebagai($this->guru)->post("$u/kirim", ['semester' => 2])->assertSessionHasErrors('kirim');
        $this->post("$u/kirim", ['semester' => 1])->assertSessionHasNoErrors();
        $this->get("$u?semester=1")->assertOk()->assertSee('Nilai sudah dikirim')->assertSee('Tarik kembali');
        $this->assertSame('tolak', $this->kirim([['k' => 'pts', 'v' => 1]])->json('hasil.0.status'));
        $this->post("$u/kirim", ['semester' => 1])->assertForbidden();
        $lain = Pengguna::whereNotIn('id', [$this->guru->id, $this->k->wali_id])->where('admin', false)->first();
        $this->sebagai($lain)->post("$u/tarik", ['semester' => 1])->assertForbidden();
        $this->sebagai($this->k->wali)->get("$u?semester=1")->assertSee('Kembalikan ke guru');
        $this->post("$u/tarik", ['semester' => 1])->assertSessionHasNoErrors();
        $this->assertSame(0, KirimanNilai::whereIn('mapel_id', $this->k->mapel()->pluck('id'))->count());
        $this->assertTrue(CatatanPerubahan::where('tindakan', 'like', 'Mengembalikan ke guru nilai Matematika%')->exists());
    }

    public function test_catatan_perubahan_digabung_per_sepuluh_menit(): void
    {
        CatatanPerubahan::query()->delete();
        $this->sebagai($this->guru)->kirim([['k' => 'pts', 'v' => 70]]);
        $this->kirim([['k' => 'pts', 'v' => 75, 'd' => 70]]);
        $this->kirim([['k' => 'pas', 'v' => 80]]);
        $c = CatatanPerubahan::sole();
        $nama = $this->a->murid->nama;
        $this->assertEquals([["$nama, PTS" => null, "$nama, PAS" => null], ["$nama, PTS" => 75, "$nama, PAS" => 80]], [$c->sebelum, $c->sesudah]);
        $this->travel(11)->minutes();
        $this->kirim([['k' => 'pas', 'v' => 81, 'd' => 80]]);
        $this->assertSame(2, CatatanPerubahan::count());
        $this->sebagai(Pengguna::where('admin', true)->first())->get('/catatan')->assertOk()->assertSee("$nama, PTS");
    }

    public function test_format_excel_bisa_diisi_lalu_diimpor(): void
    {
        $u = "/kelas/{$this->k->id}/mapel/{$this->mtk->id}/excel";
        $f = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($f, $this->sebagai($this->guru)->get("$u?semester=1")->assertOk()->getContent());
        $b = Baca::berkas($f)['Nilai'];
        $judul = array_map(fn ($j) => [$j, 12], array_values($b[3]));
        $baris = collect($b)->filter(fn ($x, $r) => $r > 3)->map(fn ($x) => array_map(fn ($c) => (string) ($x[$c] ?? ''), range(1, count($judul))))->values()->all();
        $i = collect($baris)->search(fn ($x) => (int) $x[0] === $this->a->id);
        [$pts, $pas, $akhir] = [count($judul) - 3, count($judul) - 2, count($judul) - 1];
        $baris[$i][$pts] = '70';
        $baris[$i][$pas] = 'sembilan';
        $lain = $i === 0 ? 1 : 0;
        $baris[$lain][$akhir] = '55';
        $impor = fn ($j, $b) => $this->post($u, ['semester' => 1, 'file' => UploadedFile::fake()->createWithContent('n.xlsx', Tulis::lembar('Nilai', 'x', $j, $b))]);
        $impor($judul, [...$baris, ['999999', '', 'Tidak ada']])->assertSessionHasNoErrors();
        $g = session('galatImpor');
        $this->assertCount(3, $g);
        $this->assertStringContainsString('murid tidak ditemukan', $g[0]);
        $n = Nilai::where(['anggota_id' => $this->a->id, 'mapel_id' => $this->mtk->id, 'semester' => 1])->first();
        $this->assertEquals([70, null, 70], [$n->pts, $n->pas, $n->akhir]);
        /* TP diganti setelah format diunduh: file lama ditolak, tidak salah masuk kolom */
        $this->mtk->tujuan()->where('semester', 1)->first()->update(['isi' => 'kalimat lain']);
        $impor($judul, $baris)->assertSessionHasErrors('file');
        $impor([['Nama', 10]], [['x']])->assertSessionHasErrors('file');
        $this->sebagai(Pengguna::where('admin', true)->first());
        $impor($judul, $baris)->assertForbidden();
    }

    public function test_nilai_kurtilas_satu_desimal(): void
    {
        $k = Kelas::where('kurikulum', 'k13')->first();
        StatusRapor::where('kelas_id', $k->id)->update(['status' => 'draf']);
        KirimanNilai::whereIn('mapel_id', $k->mapel()->pluck('id'))->delete();
        $m = $k->mapel()->where('nama', 'Geografi')->first();
        $a = $k->anggota()->first();
        Nilai::where(['anggota_id' => $a->id, 'mapel_id' => $m->id])->delete();
        $r = $this->sebagai($k->wali)->kirim([['a' => $a->id, 'm' => $m->id, 'k' => 'keterampilan', 'v' => '86,25'], ['a' => $a->id, 'm' => $m->id, 'k' => 'ph1', 'v' => 75.5]], 1, $k)->json();
        $this->assertEquals([86.3, 75.5], array_column($r['hasil'], 'v'), json_encode($r['hasil']));
        $i = $r['murid'][$a->id]['mapel'][$m->id];
        $this->assertEquals([76, 'C', 86.3, 'B+'], [$i['akhir']['v'], $i['akhir']['sebutan'], $i['keterampilan']['v'], $i['keterampilan']['sebutan']]);
        $this->assertSame('ok', $this->kirim([['a' => $a->id, 'm' => null, 'k' => 'sikap', 'v' => ['sp' => 'A', 'so' => 'B'], 'd' => Rapor::where(['anggota_id' => $a->id, 'semester' => 1])->first()?->sikap]], 1, $k)->json('hasil.0.status'));
        $this->assertSame(Deskripsi::sikap('A'), Lembar::kelas($k, 1, [$a->id])->first()->sikap('sp'));
        foreach (["/mapel/$m->id", "/murid/$a->id", ''] as $x) {
            $this->get("/kelas/$k->id$x?semester=1")->assertOk();
        }
        /* cara "nilai akhir saja": rincian lama tidak menimpa nilai yang diketik */
        $s = Sekolah::first();
        $s->update(['aturan' => array_replace_recursive($s->aturan, ['kurtilas' => ['cara' => 'akhir']])]);
        $this->kirim([['a' => $a->id, 'm' => $m->id, 'k' => 'akhir', 'v' => 90, 'd' => 76]], 1, $k);
        \App\Rapor\HitungUlang::semua();
        $this->assertEquals(90, Nilai::where(['anggota_id' => $a->id, 'mapel_id' => $m->id, 'semester' => 1])->value('akhir'));
    }

    public function test_sesi_habis_dijawab_json(): void
    {
        $this->postJson("/kelas/{$this->k->id}/simpan", ['semester' => 1, 'ubah' => []])->assertUnauthorized();
        $this->guru->aktif = false;
        $this->guru->save();
        $this->sebagai($this->guru)->postJson("/kelas/{$this->k->id}/simpan", ['semester' => 1, 'ubah' => []])->assertUnauthorized();
    }

    public function test_murid_yang_pindah_di_semester_2(): void
    {
        $this->a->update(['sampai_semester' => 1]);
        $u = "/kelas/{$this->k->id}/murid/{$this->a->id}";
        $this->sebagai($this->k->wali)->get("$u?semester=1")->assertOk()->assertSee('Catatan wali kelas');
        $this->get("$u?semester=2")->assertOk()->assertSee('Tidak terdaftar di semester 2');
        $this->assertSame('tolak', $this->kirim([['k' => 'pts', 'v' => 80]], 2)->json('hasil.0.status'));
        $this->assertNotNull(Murid::find($this->a->murid_id));
    }

    private static function bukuLama(): array
    {
        $o = fn ($r, $isi) => [$r => $isi];
        $nilai = fn ($a, $b) => [6 => [2 => '0099000001', 3 => 'Budi Contoh', 4 => $a, 7 => $b], 7 => [2 => '0099000002', 3 => 'Cici Contoh', 4 => 78, 7 => '80,5']];

        return ['data siswa' => [5 => [1 => 1, 2 => 'Budi Contoh', 3 => '1', 4 => '0099000001', 5 => 'Subang', 6 => '21 Mei 2009', 7 => 'Laki-laki', 8 => 'Islam'], 6 => [1 => 2, 2 => 'Cici Contoh', 3 => '2', 4 => '0099000002', 7 => 'P']],
            'RAPORT SIKAP' => $o(2, [8 => 'XI IPS 1']) + $o(3, [8 => '2/Genap']) + $o(4, [8 => '2025/2026']) + $o(22, [6 => 'Subang, 20 Juni 2026']) + $o(28, [6 => 'Tidak Dikenal, S.Pd.']),
            'SIKAP' => [5 => [2 => '0099000001', 4 => 'A', 6 => 'B']], 'EKSDH' => [3 => [4 => 'Pramuka', 6 => 'Futsal'], 6 => [2 => '0099000001', 4 => 'A', 6 => '-', 14 => 2, 15 => '-', 16 => 1, 17 => 'Rajin.']],
            'GEO' => $nilai(90.25, 88), 'BSUN' => $nilai(85, '-')];
    }

    public function test_impor_excel_rapor_lama(): void
    {
        $this->sebagai(Pengguna::where('admin', true)->first());
        $r = \App\Rapor\Excel\RaporLama::baca(self::bukuLama());
        $this->assertSame(['XI IPS 1', 11, 'IPS', 2, '2025/2026', '2026-06-20'], [$r['kelas'], $r['tingkat'], $r['jurusan'], $r['semester'], $r['tahun'], $r['tanggal']]);
        $h = \App\Rapor\Excel\RaporLama::simpan($r);
        $this->assertSame([2, []], [$h['murid'], $h['lewat']]);
        $l = Lembar::kelas($h['kelas'], 2)->first();
        $v = fn ($n, $j = 'akhir') => $l->nilai->get($l->mapel->firstWhere('nama', $n)->id)?->$j;
        $this->assertEquals([90.3, 88, 85, null], [$v('Geografi'), $v('Geografi', 'keterampilan'), $v('Bahasa Sunda'), $v('Bahasa Sunda', 'keterampilan')]);
        $this->assertSame([2, 0, 1, 'Rajin.', 'A', 1], [$l->rapor->sakit, $l->rapor->izin, $l->rapor->alpa, $l->rapor->catatan, $l->rapor->sikap['sp'], count($l->rapor->ekstrakurikuler)]);
        $this->assertFalse($l->mapel->contains('nama', 'Muatan Lokal'));
        \App\Rapor\Excel\RaporLama::simpan($r);
        $this->assertSame(2, $h['kelas']->anggota()->count(), 'diimpor ulang tidak menjadi ganda');
        StatusRapor::where(['kelas_id' => $h['kelas']->id, 'semester' => 2])->update(['status' => 'dikunci']);
        $this->assertNotNull(\App\Rapor\Excel\RaporLama::periksa($r)['galat']);
        $this->get('/impor/lama')->assertOk();
        $this->post('/impor/lama', ['file' => UploadedFile::fake()->createWithContent('a.xlsx', Tulis::lembar('X', 'x', [['a', 1]], []))])->assertSessionHasErrors('file');
    }
}
