<?php

namespace App\Rapor;

use App\Models\CetakanRapor;
use App\Models\Kelas;
use App\Models\KepalaSekolah;
use App\Models\Mapel;
use App\Models\Murid;
use App\Models\Sekolah;
use App\Models\StatusRapor;
use Illuminate\Support\Collection;

/**
 * Isi rapor, leger, dan pelengkap satu kelas untuk dicetak. Bentuknya sama dengan susunRapor() di versi demo, dan PDF serta Excel dibuat di browser dari isi ini.
 * Saat rapor dikunci, isinya dibekukan, jadi perubahan data sekolah, murid, atau aturan nilai sesudahnya tidak mengubah rapor yang sudah disetujui.
 */
final class Cetakan
{
    public const VERSI = 1;

    private const TITIK = '....................';

    private const PREDIKAT = ['Sangat baik' => 'A', 'Baik' => 'B', 'Cukup' => 'C', 'Perlu ditingkatkan' => 'D'];

    private const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    /** Isi terkini, tanpa logo dan foto. */
    public static function buat(Kelas $k, int $s): array
    {
        $k->load(['status', 'wali']);
        $sek = Sekolah::firstOrFail();
        $tgl = ($t = $k->status->firstWhere('semester', $s)?->tanggal_rapor) ? substr((string) $t, 0, 10) : null;
        $kepsek = MasaJabatan::pada(KepalaSekolah::all()->map(fn ($p) => ['nama' => $p->nama, 'nip' => (string) $p->nip, 'mulai' => $p->mulai ? substr((string) $p->mulai, 0, 10) : null]), $k->tahun_ajaran, $s, $tgl);
        $ttd = ['tempat' => ($sek->kota ?: self::TITIK).', '.(self::tanggal($tgl) ?: self::TITIK), 'wali' => $k->wali->nama ?? '', 'nipWali' => (string) ($k->wali->nip ?? ''),
            'kepsek' => $kepsek['nama'] ?? '', 'nipKepsek' => $kepsek['nip'] ?? ''];
        $lembar = Lembar::kelas($k, $s)->values();
        $dikunci = $k->statusSemester($s) === 'dikunci';
        $contoh = (bool) ($sek->aturanNilai()->lain['contoh'] ?? false);
        $mapel = $k->mapel()->get();
        $susun = fn (?Lembar $l) => $k->kurikulum === 'k13' ? self::kurtilas($k, $s, $l, $sek, $ttd, $mapel, $dikunci, $contoh) : self::merdeka($k, $s, $l, $sek, $ttd, $mapel, $dikunci, $contoh);
        $sekolah = [];
        foreach (PindahData::SEKOLAH as $ke => $dari) {
            $sekolah[$ke] = (string) $sek->$dari;
        }

        return ['versi' => self::VERSI, 'dibuat' => now()->toIso8601String(), 'contoh' => $contoh,
            'kelas' => ['nama' => $k->nama, 'tahun' => $k->tahun_ajaran, 'tingkat' => $k->tingkat, 'k13' => $k->kurikulum === 'k13', 'semester' => $s, 'wali' => $k->wali->nama ?? ''],
            'sekolah' => $sekolah + ['kepsek' => $ttd['kepsek'], 'nipKepsek' => $ttd['nipKepsek'], 'tanggal' => self::tanggal($tgl)],
            'rapor' => $lembar->map(fn ($l) => ['a' => $l->anggota->id, 'nama' => $l->anggota->murid->nama, 'r' => $susun($l)])->all(),
            'kosong' => $susun(null),
            'pelengkap' => $lembar->map(fn ($l) => ['a' => $l->anggota->id] + self::identitas($l->anggota->murid))->all(),
            'leger' => self::leger($k, $lembar, $mapel)];
    }

    /** Dipanggil tepat setelah status menjadi dikunci. */
    public static function bekukan(StatusRapor $st): CetakanRapor
    {
        $isi = json_encode(self::buat($st->kelas()->first(), $st->semester), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $st->cetakan()->delete();

        return $st->cetakan()->create(['isi' => $isi, 'sidik' => hash('sha256', $isi)]);
    }

    /** Yang dicetak: salinan beku bila dikunci, selain itu isi terkini. Logo dan foto selalu yang terbaru. */
    public static function untuk(Kelas $k, int $s): array
    {
        $st = $k->status()->where('semester', $s)->first();
        $beku = $st?->status === 'dikunci' ? $st->cetakan()->first() : null;
        $p = $beku ? $beku->isi() : self::buat($k, $s);
        $p['beku'] = $beku ? ['pada' => $st->dikunci_pada?->toIso8601String(), 'sidik' => $beku->sidik] : null;
        $logo = Foto::aman(Sekolah::first()?->logo);
        $p['sekolah']['logo'] = $logo;
        $p['kosong']['logo'] = $logo;
        foreach ($p['rapor'] as &$r) {
            $r['r']['logo'] = $logo;
        }
        $foto = Murid::whereIn('id', $k->anggota()->whereIn('id', array_column($p['pelengkap'], 'a'))->pluck('murid_id'))->get(['id', 'foto'])->keyBy('id');
        $murid = $k->anggota()->pluck('murid_id', 'id');
        foreach ($p['pelengkap'] as &$x) {
            $x['foto'] = Foto::aman($foto[$murid[$x['a']] ?? 0]->foto ?? null);
        }

        return $p;
    }

    public static function tanggal(?string $t): string
    {
        if (! $t || ! preg_match('/^(\d{4})-(\d\d)-(\d\d)/', $t, $m)) {
            return '';
        }

        return (int) $m[3].' '.self::BULAN[(int) $m[2] - 1].' '.$m[1];
    }

    private static function kaki(Kelas $k, ?Murid $m, bool $dikunci, bool $contoh): string
    {
        return implode('  |  ', array_filter([$k->nama, $m->nama ?? '', $m->nis ?? '', $m && ! $dikunci ? 'DRAF, belum dikunci admin' : '', $m && $contoh ? 'DATA CONTOH' : ''], fn ($x) => $x !== ''));
    }

    private static function namaMapel(?Lembar $l, Mapel $m): string
    {
        return $l ? $l->namaMapel($m) : ($m->agama ? Lembar::namaAgama('') : $m->nama);
    }

    private static function bulat(?float $v): int|string
    {
        return $v === null ? '' : (int) round($v);
    }

    /** @param Collection<int, Mapel> $semua */
    private static function merdeka(Kelas $k, int $s, ?Lembar $l, Sekolah $sek, array $ttd, Collection $semua, bool $dikunci, bool $contoh): array
    {
        $m = $l?->anggota->murid;
        $mapel = $l ? $l->mapel : $semua->where('kelompok', '!=', 'pilihan');
        $baris = fn (string $kel) => $mapel->where('kelompok', $kel)->values()->map(fn ($x, $i) => ['no' => $i + 1, 'nama' => self::namaMapel($l, $x), 'nilai' => $l ? self::bulat($l->nilai->get($x->id)?->akhir) : '', 'desk' => $l ? $l->deskripsi($x) : ''])->all();
        [$w, $p, $mu] = [$baris('wajib'), $baris('pilihan'), $baris('mulok')];
        if (! $l && $k->tingkat > 10) {
            $p = array_map(fn ($no) => ['no' => $no, 'nama' => '', 'nilai' => '', 'desk' => ''], range(1, 5));
        }
        if ($k->tingkat === 10) {
            $grup = [['judul' => '', 'baris' => array_map(fn ($x, $i) => ['no' => $i + 1] + $x, [...$w, ...$p, ...$mu], array_keys([...$w, ...$p, ...$mu]))]];
        } else {
            $grup = [['judul' => 'A. Kelompok Mata Pelajaran Wajib', 'baris' => $w], ['judul' => 'B. Kelompok Mata Pelajaran Pilihan', 'baris' => $p]];
            if ($mu) {
                $grup[] = ['judul' => 'C. Muatan Lokal', 'baris' => $mu];
            }
        }
        $r = $l?->rapor;
        $eks = array_values(array_map(fn ($e, $i) => ['no' => $i + 1, 'nama' => $e['nama'], 'ket' => Lembar::ekstrakurikuler($e)], $x = array_values(array_filter($r->ekstrakurikuler ?? [], fn ($e) => ($e['nama'] ?? '') !== '')), array_keys($x)));
        while (count($eks) < 2) {
            $eks[] = ['no' => count($eks) + 1, 'nama' => '', 'ket' => ''];
        }
        $hari = fn (?int $v) => $l ? ($v ?? 0).' hari' : '... hari';

        return ['kosong' => ! $l, 'judul' => 'LAPORAN HASIL BELAJAR (RAPOR)',
            'kiri' => [['Nama Murid', $m->nama ?? ''], ['NISN', $m->nisn ?? ''], ['Sekolah', $sek->nama], ['Alamat', $sek->alamat]],
            'kanan' => [['Kelas', $k->nama], ['Fase', $k->tingkat === 10 ? 'E' : 'F'], ['Semester', $s === 1 ? '1 (Ganjil)' : '2 (Genap)'], ['Tahun Ajaran', $k->tahun_ajaran]],
            'grup' => $grup, 'koku' => $l ? $l->kokurikuler() : '', 'eks' => $eks,
            'absen' => [['Sakit', $hari($r?->sakit)], ['Izin', $hari($r?->izin)], ['Tanpa Keterangan', $hari($r?->alpa)]], 'catatan' => $r->catatan ?? '',
            'putusan' => $s === 2 ? (! $l && $k->tingkat < 12 ? '................................................' : ($r->putusan ?? '')) : '',
            'ttd' => $ttd, 'prestasi' => self::prestasi($r?->prestasi), 'kaki' => self::kaki($k, $m, $dikunci, $contoh)];
    }

    private static function prestasi(?array $isi, int $min = 0): array
    {
        $p = array_values(array_filter($isi ?? [], fn ($x) => ($x['nama'] ?? '') !== ''));
        $p = array_map(fn ($x, $i) => ['no' => $i + 1, 'nama' => $x['nama'], 'ket' => (string) ($x['ket'] ?? '')], $p, array_keys($p));
        while (count($p) < $min) {
            $p[] = ['no' => count($p) + 1, 'nama' => '', 'ket' => ''];
        }

        return $p;
    }

    /** @param Collection<int, Mapel> $semua */
    private static function kurtilas(Kelas $k, int $s, ?Lembar $l, Sekolah $sek, array $ttd, Collection $semua, bool $dikunci, bool $contoh): array
    {
        $m = $l?->anggota->murid;
        $r = $l?->rapor;
        $kkm = $sek->aturanNilai()->kurtilas['kkm'];
        $mapel = $l ? $l->mapel : $semua;
        $tabel = fn (string $asp) => array_values(array_filter(array_map(fn ($g) => ['judul' => "Kelompok $g", 'baris' => $mapel->where('kelompok', $g)->values()->map(fn ($x, $i) => ['no' => $i + 1, 'nama' => self::namaMapel($l, $x), 'kkm' => $kkm,
            'nilai' => $l ? KolomNilai::tulis($l->nilai->get($x->id)?->$asp) : '', 'pred' => $l ? $l->sebutan($l->nilai->get($x->id)?->$asp) : '', 'desk' => $l ? $l->deskripsi($x, $asp) : ''])->all()], ['A', 'B', 'C']), fn ($g) => $g['baris']));
        $eks = array_values(array_filter($r->ekstrakurikuler ?? [], fn ($e) => ($e['nama'] ?? '') !== ''));
        $eks = array_map(fn ($e, $i) => ['no' => $i + 1, 'nama' => $e['nama'], 'pred' => self::PREDIKAT[$e['pred'] ?? ''] ?? '', 'ket' => Lembar::ekstrakurikuler($e)], $eks, array_keys($eks));
        while (count($eks) < 4) {
            $eks[] = ['no' => count($eks) + 1, 'nama' => '', 'pred' => '', 'ket' => ''];
        }
        $hari = fn (?int $v) => $l ? ($v ? (string) $v : '-') : '.....';
        $putusan = $s === 2 && ($r->putusan ?? '') !== '' ? "Keputusan: $r->putusan." : '';

        return ['k13' => true, 'kosong' => ! $l,
            'kiri' => [['Nama Sekolah', $sek->nama], ['Alamat', $sek->alamat], ['Nama Peserta Didik', $m->nama ?? ''], ['NIS/NISN', implode(' / ', array_filter([$m->nis ?? '', $m->nisn ?? ''], fn ($x) => $x !== ''))]],
            'kanan' => [['Kelas', $k->nama], ['Semester', $s === 1 ? '1/Ganjil' : '2/Genap'], ['Tahun Pelajaran', $k->tahun_ajaran], ['', '']],
            'sikap' => [['1. Sikap Spiritual', $r->sikap['sp'] ?? '', $l ? $l->sikap('sp') : ''], ['2. Sikap Sosial', $r->sikap['so'] ?? '', $l ? $l->sikap('so') : '']],
            'tabel' => [['B. PENGETAHUAN', 'Pengetahuan', $tabel('akhir')], ['C. KETERAMPILAN', 'Keterampilan', $tabel('keterampilan')]],
            'eks' => $eks, 'prestasi' => self::prestasi($r?->prestasi, 4),
            'absen' => [['Sakit', $hari($r?->sakit)], ['Izin', $hari($r?->izin)], ['Tanpa Keterangan', $hari($r?->alpa)]],
            'catatan' => implode("\n", array_filter([$r->catatan ?? '', $putusan], fn ($x) => $x !== '')), 'ttd' => $ttd, 'kaki' => self::kaki($k, $m, $dikunci, $contoh)];
    }

    /** Nama kolom mengikuti versi demo, supaya pembuat PDF-nya sama. */
    private static function identitas(Murid $m): array
    {
        $o = ['nisn' => $m->nisn ?? '', 'lahir' => $m->tanggal_lahir ? substr((string) $m->tanggal_lahir, 0, 10) : '', 'terimaTgl' => $m->diterima_tanggal ? substr((string) $m->diterima_tanggal, 0, 10) : ''];
        foreach (PindahData::IDENTITAS as $ke => $dari) {
            $o[$ke] = (string) $m->$dari;
        }

        return $o;
    }

    /**
     * @param  Collection<int, Lembar>  $lembar
     * @param  Collection<int, Mapel>  $mapel
     */
    private static function leger(Kelas $k, Collection $lembar, Collection $mapel): array
    {
        $k13 = $k->kurikulum === 'k13';
        $pakai = $mapel->filter(fn ($m) => $m->kelompok !== 'pilihan' || $lembar->contains(fn ($l) => $l->mapel->contains('id', $m->id)))->values();

        return ['aspek' => $k13 ? [['akhir', 'Pengetahuan'], ['keterampilan', 'Keterampilan']] : [['akhir', '']], 'kktp' => $lembar->first()?->tuntas() ?? ($k13 ? Sekolah::firstOrFail()->aturanNilai()->kurtilas['kkm'] : Sekolah::firstOrFail()->aturanNilai()->batas['kktp']),
            'namaKkm' => $k13 ? 'KKM' : 'KKTP', 'mapel' => $pakai->map(fn ($m) => $m->agama ? 'Pendidikan Agama dan Budi Pekerti' : $m->nama)->all(),
            'murid' => $lembar->map(fn ($l) => ['nama' => $l->anggota->murid->nama, 'nis' => $l->anggota->murid->nis, 'nisn' => $l->anggota->murid->nisn ?? '',
                'nilai' => collect(['akhir', 'keterampilan'])->mapWithKeys(fn ($asp) => [$asp => $pakai->map(fn ($m) => $l->mapel->contains('id', $m->id) ? $l->nilai->get($m->id)?->$asp : '-')->all()])->all(),
                'absen' => [(int) $l->rapor?->sakit, (int) $l->rapor?->izin, (int) $l->rapor?->alpa]])->all()];
    }
}
