<?php

namespace Tests\Feature;

use App\Models\AnggotaKelas;
use App\Models\CatatanPerubahan;
use App\Models\CetakanRapor;
use App\Models\Kelas;
use App\Models\KepalaSekolah;
use App\Models\KirimanNilai;
use App\Models\Mapel;
use App\Models\MapelPilihan;
use App\Models\Murid;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\NilaiUjian;
use App\Models\Pengguna;
use App\Models\Rapor;
use App\Models\Sekolah;
use App\Models\StatusRapor;
use App\Models\TujuanPembelajaran;
use App\Rapor\Cetakan;
use App\Rapor\HitungUlang;
use App\Rapor\PindahData;
use App\Rapor\RaporDikunci;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class KunciTest extends TestCase
{
    use RefreshDatabase;

    private Kelas $k;

    private Pengguna $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $f = sys_get_temp_dir().'/rapor-'.bin2hex(random_bytes(4));
        touch($f);
        config(['rapor.penanda' => $f]);
        app(PindahData::class)->jalankan(json_decode(file_get_contents(database_path('data/contoh.json')), true), 'sandi-contoh-1');
        Pengguna::query()->update(['wajib_ganti_sandi' => false]);
        $this->k = Kelas::where('nama', 'X-1')->first();
        $this->admin = Pengguna::where('admin', true)->first();
    }

    private function sebagai(Pengguna $p): static
    {
        return $this->flushSession()->actingAs($p);
    }

    private function statusKelas(int $s = 1): string
    {
        return StatusRapor::where(['kelas_id' => $this->k->id, 'semester' => $s])->value('status');
    }

    /** Mengajukan lalu mengunci semester 1 kelas X-1. */
    private function kunci(): void
    {
        $this->sebagai($this->k->wali)->post("/kelas/{$this->k->id}/ajukan", ['semester' => 1])->assertSessionHasNoErrors();
        $this->sebagai($this->admin)->post("/kelas/{$this->k->id}/kunci", ['semester' => 1])->assertSessionHasNoErrors();
        $this->assertSame('dikunci', $this->statusKelas());
    }

    public function test_alur_ajukan_kembalikan_kunci_dan_buka(): void
    {
        $u = "/kelas/{$this->k->id}";
        $wali = $this->k->wali;
        $guru = Pengguna::find($this->k->mapel()->where('guru_id', '!=', $wali->id)->value('guru_id'));
        $this->sebagai($guru)->post("$u/ajukan", ['semester' => 1])->assertForbidden();
        $this->sebagai($this->admin)->post("$u/ajukan", ['semester' => 1])->assertForbidden();
        $this->sebagai($this->admin)->post("$u/kunci", ['semester' => 1])->assertForbidden();
        $this->sebagai($wali)->get("$u?semester=1")->assertOk()->assertSee('Ajukan ke admin');
        $this->post("$u/ajukan", ['semester' => 1])->assertRedirect("$u?semester=1");
        $this->assertSame('diajukan', $this->statusKelas());
        $this->post("$u/kunci", ['semester' => 1])->assertForbidden();
        $this->get("$u?semester=1")->assertSee('Batalkan pengajuan');
        $this->post("$u/batal-ajukan", ['semester' => 1]);
        $this->assertSame('draf', $this->statusKelas());
        $this->post("$u/ajukan", ['semester' => 1]);
        $this->sebagai($this->admin)->get("$u?semester=1")->assertSee('Kunci rapor')->assertSee('Kembalikan ke wali kelas');
        $this->post("$u/kembalikan", ['semester' => 1, 'alasan' => ' '])->assertSessionHasErrors('alasan');
        $this->post("$u/kembalikan", ['semester' => 1, 'alasan' => 'Nilai Fisika belum lengkap']);
        $this->assertSame('draf', $this->statusKelas());
        $this->sebagai($wali)->get("$u?semester=1")->assertSee('Dikembalikan admin:')->assertSee('Nilai Fisika belum lengkap');
        $this->post("$u/ajukan", ['semester' => 1]);
        $this->sebagai($this->admin)->post("$u/kunci", ['semester' => 1]);
        $st = StatusRapor::where(['kelas_id' => $this->k->id, 'semester' => 1])->first();
        $this->assertSame([$this->admin->id, ''], [$st->dikunci_oleh, $st->alasan_kembali]);
        $this->assertNotNull($st->cetakan);
        $this->get("$u?semester=1")->assertSee('Dikunci Operator Sekolah')->assertSee('Buka kunci');
        $this->sebagai($wali)->post("$u/buka-kunci", ['semester' => 1, 'alasan' => 'x'])->assertForbidden();
        $this->sebagai($this->admin)->post("$u/buka-kunci", ['semester' => 1])->assertSessionHasErrors('alasan');
        $this->assertSame('dikunci', $this->statusKelas());
        $this->post("$u/buka-kunci", ['semester' => 1, 'alasan' => 'Nilai Matematika salah ketik']);
        $this->assertSame('draf', $this->statusKelas());
        $this->assertSame(0, CetakanRapor::count() - StatusRapor::where('status', 'dikunci')->count());
        $this->assertTrue(CatatanPerubahan::where('tindakan', 'Membuka kunci rapor kelas X-1 semester 1. Alasan: Nilai Matematika salah ketik')->where('pengguna_id', $this->admin->id)->exists());
        $this->assertSame(5, CatatanPerubahan::where('objek', 'kelas')->where('objek_id', $this->k->id)->where('tindakan', 'like', '%rapor kelas X-1 semester 1%')->count() - 2);
    }

    /** Syarat selesai Tahap 6: nilai pada rapor yang dikunci tidak bisa diubah lewat jalur mana pun. */
    public function test_rapor_dikunci_tidak_bisa_diubah_lewat_jalur_mana_pun(): void
    {
        KirimanNilai::whereIn('mapel_id', $this->k->mapel()->pluck('id'))->delete();
        $this->kunci();
        $a = $this->k->anggota()->first();
        $m = $this->k->mapel()->where('kelompok', 'wajib')->first();
        $guru = Pengguna::find($m->guru_id);
        $id = $this->k->id;
        $nilai = Nilai::where(['anggota_id' => $a->id, 'mapel_id' => $m->id, 'semester' => 1])->first();
        $tp = $m->tujuan()->where('semester', 1)->first();
        $sebelum = $this->sidikData();

        /* halaman dan formulir */
        foreach ([$guru, $this->k->wali] as $p) {
            $r = $this->sebagai($p)->postJson("/kelas/$id/simpan", ['semester' => 1, 'ubah' => [['a' => $a->id, 'm' => $m->id, 'k' => 'pts', 'v' => 1], ['a' => $a->id, 'm' => null, 'k' => 'catatan', 'v' => 'x'], ['a' => $a->id, 'm' => null, 'k' => 'sakit', 'v' => 9]]]);
            $this->assertSame(['tolak', 'tolak', 'tolak'], array_column($r->json('hasil'), 'status'));
        }
        $this->sebagai($guru)->post("/kelas/$id/mapel/$m->id/kirim", ['semester' => 1])->assertForbidden();
        $this->post("/kelas/$id/mapel/$m->id/tp", ['semester' => 1, 'tp' => ['baru']])->assertForbidden();
        $this->post("/kelas/$id/mapel/$m->id/excel", ['semester' => 1, 'file' => UploadedFile::fake()->create('n.xlsx')])->assertForbidden();
        $this->sebagai($this->k->wali)->post("/kelas/$id/tema", ['semester' => 1, 'tema' => 'Laut'])->assertForbidden();
        $this->sebagai($this->admin);
        $this->post("/kelas/$id/hapus")->assertSessionHasErrors();
        $this->post("/kelas/$id/hapus-mapel/$m->id")->assertSessionHasErrors();
        $this->post("/murid/$a->murid_id/hapus")->assertSessionHasErrors();
        $this->post("/kelas/$id/ubah", ['tahun_ajaran' => $this->k->tahun_ajaran, 'nama' => 'X-1', 'tingkat' => 10, 'kurikulum' => 'k13', 'jurusan' => 'IPS'])->assertSessionHasErrors();
        $this->post('/sekolah/aturan', ['batas' => ['sb' => 95, 'baik' => 85, 'kktp' => 80, 'intensif' => 50]] + Sekolah::first()->aturan);

        /* kode yang lolos dari pemeriksaan hak akses tetap ditolak di model */
        $coba = [
            fn () => $nilai->update(['akhir' => 1]),
            fn () => $nilai->delete(),
            fn () => Nilai::where('anggota_id', $a->id)->update(['akhir' => 1]),
            fn () => Nilai::where('anggota_id', $a->id)->delete(),
            fn () => Nilai::create(['anggota_id' => $a->id, 'mapel_id' => $this->k->mapel()->where('kelompok', 'mulok')->value('id') ?? $m->id, 'semester' => 1, 'akhir' => 50]),
            fn () => NilaiTp::where('nilai_id', $nilai->id)->update(['angka' => 1]),
            fn () => NilaiTp::create(['nilai_id' => $nilai->id, 'tujuan_pembelajaran_id' => $tp->id, 'angka' => 1]),
            fn () => Rapor::where(['anggota_id' => $a->id, 'semester' => 1])->update(['catatan' => 'diubah']),
            fn () => Rapor::where('anggota_id', $a->id)->delete(),
            fn () => NilaiUjian::create(['ujian_id' => \App\Models\Ujian::value('id'), 'anggota_id' => $a->id, 'semester' => 1, 'angka' => 1]),
            fn () => MapelPilihan::create(['anggota_id' => $a->id, 'mapel_id' => $m->id, 'semester' => 1]),
            fn () => $tp->update(['isi' => 'diubah']),
            fn () => TujuanPembelajaran::where('mapel_id', $m->id)->where('semester', 1)->delete(),
            fn () => KirimanNilai::create(['mapel_id' => $m->id, 'semester' => 1]),
            fn () => $m->update(['nama' => 'Lain']),
            fn () => $m->delete(),
            fn () => Mapel::whereKey($m->id)->delete(),
            fn () => $this->k->update(['kurikulum' => 'k13']),
            fn () => $this->k->delete(),
            fn () => Kelas::whereKey($id)->delete(),
            fn () => $a->update(['sampai_semester' => 0, 'dari_semester' => 2]),
            fn () => $a->delete(),
            fn () => AnggotaKelas::create(['kelas_id' => $id, 'murid_id' => Murid::whereNotIn('id', $this->k->anggota()->pluck('murid_id'))->value('id')]),
            fn () => $a->murid->delete(),
            fn () => StatusRapor::where(['kelas_id' => $id, 'semester' => 1])->update(['tema_kokurikuler' => 'x']),
            fn () => StatusRapor::where(['kelas_id' => $id, 'semester' => 1])->delete(),
            fn () => CetakanRapor::query()->first()->update(['isi' => '{}']),
        ];
        foreach ($coba as $i => $f) {
            try {
                $f();
                $this->fail("Jalur $i tidak ditolak");
            } catch (RaporDikunci) {
            }
        }
        HitungUlang::semua();
        $this->assertSame($sebelum, $this->sidikData(), 'tidak ada yang berubah');

        /* yang tidak tercetak tetap boleh, dan semester 2 tetap bisa diisi */
        $m->refresh()->update(['guru_id' => $this->k->wali_id]);
        $this->sebagai($this->k->wali)->postJson("/kelas/$id/simpan", ['semester' => 2, 'ubah' => [['a' => $a->id, 'm' => null, 'k' => 'catatan', 'v' => 'Semester dua', 'd' => Rapor::where(['anggota_id' => $a->id, 'semester' => 2])->value('catatan')]]])->assertJsonPath('hasil.0.status', 'ok');
        $a->refresh()->update(['sampai_semester' => 1]);
        $this->assertSame(1, $a->fresh()->sampai_semester);
    }

    private function sidikData(): string
    {
        $ids = $this->k->anggota()->pluck('id');

        $this->k = Kelas::find($this->k->id);

        return md5(json_encode([Nilai::whereIn('anggota_id', $ids)->where('semester', 1)->orderBy('id')->get(), Rapor::whereIn('anggota_id', $ids)->where('semester', 1)->orderBy('id')->get(), NilaiTp::whereIn('nilai_id', Nilai::whereIn('anggota_id', $ids)->pluck('id'))->orderBy('id')->get(),
            $this->k->mapel()->get(), TujuanPembelajaran::whereIn('mapel_id', $this->k->mapel()->pluck('id'))->where('semester', 1)->orderBy('id')->get(), $this->k->anggota()->get()]));
    }

    /** Rapor yang dikunci dicetak dari salinannya, walau data sekolah, murid, dan aturan nilai berubah. */
    public function test_cetakan_beku_setelah_dikunci(): void
    {
        $this->kunci();
        $u = "/kelas/{$this->k->id}/cetak/data?semester=1";
        $awal = $this->get($u)->assertOk()->json();
        $this->assertNotNull($awal['beku']);
        $this->assertStringNotContainsString('DRAF', json_encode($awal['rapor']));
        $a = $this->k->anggota()->first();
        $a->murid->update(['nama' => 'Nama Baru', 'tempat_lahir' => 'Kota Lain']);
        $s = Sekolah::first();
        $s->update(['nama' => 'Sekolah Lain', 'aturan' => array_replace_recursive($s->aturan, ['batas' => ['sb' => 99, 'baik' => 98, 'kktp' => 97]])]);
        KepalaSekolah::create(['nama' => 'Kepala Lain', 'nip' => '1', 'mulai' => '2000-01-01']);
        $this->k->wali->update(['nama' => 'Wali Lain']);
        $lagi = $this->get($u)->json();
        unset($awal['beku'], $lagi['beku']);
        $this->assertSame($awal, $lagi);
        /* kelas lain yang belum dikunci memakai data terbaru dan bertanda DRAF */
        $x2 = Kelas::where('nama', 'X-2')->first();
        StatusRapor::where('kelas_id', $x2->id)->update(['status' => 'draf']);
        $p = $this->get("/kelas/$x2->id/cetak/data?semester=1")->json();
        $this->assertNull($p['beku']);
        $this->assertStringContainsString('Sekolah Lain', json_encode($p['kosong']));
        $this->assertStringContainsString('DRAF, belum dikunci admin', $p['rapor'][0]['r']['kaki']);
        /* setelah dibuka, isinya mengikuti data terbaru */
        $this->post("/kelas/{$this->k->id}/buka-kunci", ['semester' => 1, 'alasan' => 'Ganti nama']);
        $this->assertStringContainsString('Nama Baru', json_encode($this->get($u)->json('rapor')));
    }

    public function test_halaman_cetak_dan_leger(): void
    {
        $id = $this->k->id;
        $wali = $this->k->wali;
        $guru = Pengguna::find($this->k->mapel()->where('guru_id', '!=', $wali->id)->value('guru_id'));
        foreach (["/kelas/$id/cetak", "/kelas/$id/cetak/data", "/kelas/$id/leger"] as $x) {
            $this->sebagai($guru)->get($x)->assertForbidden();
            $this->sebagai($wali)->get($x)->assertOk();
        }
        $this->get("/kelas/$id/cetak?semester=1")->assertSee('Rapor belum dikunci')->assertSee('/pustaka/jspdf.umd.min.js', false);
        $a = $this->k->anggota()->first();
        $this->get("/kelas/$id/murid/$a->id?semester=1")->assertSee("/kelas/$id/cetak?semester=1&amp;murid=$a->id", false);
        $p = $this->get("/kelas/$id/cetak/data?semester=1")->assertHeader('Cache-Control', 'no-store, private')->json();
        $this->assertSame($this->k->anggotaPada(1)->count(), count($p['rapor']));
        $this->assertSame(count($p['rapor']), count($p['pelengkap']));
        $this->assertCount(count($p['leger']['mapel']), $p['leger']['murid'][0]['nilai']['akhir']);
        $this->get("/kelas/$id/leger?semester=1")->assertOk()->assertSee('PABP')->assertSee($a->murid->nama);
        $k13 = Kelas::where('kurikulum', 'k13')->first();
        $this->sebagai($this->admin)->get("/kelas/$k13->id/leger?semester=1")->assertOk()->assertSee('Keterampilan');
        $this->assertSame('17 Agustus 2026', Cetakan::tanggal('2026-08-17'));
    }

    public function test_pindah_data_membekukan_rapor_yang_sudah_dikunci(): void
    {
        $dikunci = StatusRapor::where('status', 'dikunci')->count();
        $this->assertGreaterThan(0, $dikunci);
        $this->assertSame($dikunci, CetakanRapor::count());
    }
}
