<?php

namespace App\Rapor;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\NilaiUjian;
use App\Models\StatusRapor;
use App\Models\TujuanPembelajaran;

/** Membuat kelas lengkap dengan mapel dan tujuan pembelajarannya, dan mengganti kurikulumnya. */
final class SusunKelas
{
    public const KURIKULUM = ['merdeka' => 'Kurikulum Merdeka', 'k13' => 'Kurikulum 2013 (Kurtilas)'];

    public const KELOMPOK = ['merdeka' => ['wajib' => 'Wajib', 'pilihan' => 'Pilihan', 'mulok' => 'Muatan lokal'], 'k13' => ['A' => 'Kelompok A', 'B' => 'Kelompok B', 'C' => 'Kelompok C']];

    private const SEPADAN = [['Pendidikan Pancasila', 'Pendidikan Pancasila dan Kewarganegaraan'], ['Matematika', 'Matematika (Wajib)'], ['Matematika Tingkat Lanjut', 'Matematika (Peminatan)'], ['Sejarah', 'Sejarah Indonesia'], ['Sejarah Tingkat Lanjut', 'Sejarah (Peminatan)'], ['Seni dan Budaya', 'Seni Budaya'], ['Seni, Budaya, dan Prakarya', 'Seni Budaya']];

    /** @param  ?Kelas  $contoh  kelas yang susunan mapel, TP, dan pengajarnya disalin */
    public static function buat(string $tahun, string $nama, int $tingkat, string $kurikulum, string $jurusan = '', ?int $wali = null, ?Kelas $contoh = null): Kelas
    {
        $k = Kelas::create(['tahun_ajaran' => $tahun, 'nama' => $nama, 'tingkat' => $tingkat, 'kurikulum' => $kurikulum, 'jurusan' => $kurikulum === 'k13' ? ($jurusan ?: NamaKelas::jurusan($nama)) : '', 'wali_id' => $wali]);
        foreach ([1, 2] as $s) {
            StatusRapor::create(['kelas_id' => $k->id, 'semester' => $s]);
        }
        if ($contoh && $contoh->tingkat === $tingkat && $contoh->kunciKurikulum() === $k->kunciKurikulum()) {
            self::salinMapel($contoh, $k);
        } else {
            self::mapelBawaan($k);
        }

        return $k;
    }

    /** @return array<int, array{0: string, 1: string, 2: bool}> nama, kelompok, agama */
    private static function bawaan(Kelas $k): array
    {
        if ($k->kurikulum === 'k13') {
            $x = Acuan::ambil('kurtilas');

            return [...array_map(fn ($n) => [$n, 'A', $n === $x['A'][0]], $x['A']), ...array_map(fn ($n) => [$n, 'B', false], $x['B']), ...array_map(fn ($n) => [$n, 'C', false], $x[$k->jurusan ?: 'IPS'])];
        }
        $w = Acuan::ambil('wajib')[$k->tingkat];

        return [...array_map(fn ($n) => [$n, 'wajib', $n === $w[0]], $w), ...($k->tingkat > 10 ? array_map(fn ($n) => [$n, 'pilihan', false], Acuan::ambil('buka_awal')) : []), ['Muatan Lokal', 'mulok', false]];
    }

    private static function mapelBawaan(Kelas $k): void
    {
        foreach (self::bawaan($k) as [$nama, $kel, $agama]) {
            self::tambahMapel($k, $nama, $kel, $agama);
        }
    }

    public static function tambahMapel(Kelas $k, string $nama, string $kelompok, bool $agama = false, ?int $guru = null): Mapel
    {
        $m = Mapel::create(['kelas_id' => $k->id, 'nama' => $nama, 'kelompok' => $kelompok, 'kurikulum' => $k->kunciKurikulum(), 'agama' => $agama, 'guru_id' => $guru, 'urutan' => 1 + (int) $k->mapel()->max('urutan')]);
        $tp = [];
        foreach ([1, 2] as $s) {
            foreach (Acuan::tujuanPembelajaran($nama, $k->tingkat, $s) as $i => $t) {
                $tp[] = ['mapel_id' => $m->id, 'semester' => $s, 'agama' => '', 'urutan' => $i, 'isi' => $t];
            }
        }
        TujuanPembelajaran::insert($tp);

        return $m;
    }

    /** Nama mapel yang bisa ditambahkan dan belum ada di kelas. */
    public static function pilihanMapel(Kelas $k): array
    {
        $x = Acuan::ambil('kurtilas');
        $semua = $k->kurikulum === 'k13' ? array_merge($x['A'], $x['B'], $x['IPS'], $x['IPA'])
            : [...($k->tingkat > 10 ? Acuan::ambil('pilihan') : ['Koding dan Kecerdasan Artifisial']), 'Muatan Lokal', 'Bahasa Sunda', ...Acuan::ambil('wajib')[$k->tingkat]];

        return array_values(array_diff(array_unique($semua), $k->mapel()->pluck('nama')->all()));
    }

    public static function kelompokBawaan(Kelas $k, string $nama): array
    {
        foreach (self::bawaan($k) as [$n, $kel, $agama]) {
            if ($n === $nama) {
                return [$kel, $agama];
            }
        }
        $pilihan = $k->kurikulum === 'merdeka' && in_array($nama, Acuan::ambil('pilihan'), true);

        return [$k->kurikulum === 'k13' ? 'C' : ($pilihan ? 'pilihan' : 'mulok'), false];
    }

    private static function salinMapel(Kelas $dari, Kelas $ke): void
    {
        foreach ($dari->mapel()->with('tujuan', 'guru')->get() as $m) {
            $b = Mapel::create(['kelas_id' => $ke->id, 'guru_id' => $m->guru?->aktif ? $m->guru_id : null] + $m->only('nama', 'kelompok', 'kurikulum', 'agama', 'urutan'));
            TujuanPembelajaran::insert($m->tujuan->map(fn ($t) => ['mapel_id' => $b->id] + $t->only('semester', 'agama', 'urutan', 'isi'))->all());
        }
    }

    /** Daftar mapel lama tetap disimpan, dan nilai mapel yang sepadan ikut terbawa. Dipanggil hanya saat kedua semester masih draf. */
    public static function gantiKurikulum(Kelas $k, string $kurikulum, string $jurusan): void
    {
        $lama = $k->mapel()->get();
        $k->update(['kurikulum' => $kurikulum, 'jurusan' => $kurikulum === 'k13' ? $jurusan : '']);
        if (! $k->mapel()->exists()) {
            self::mapelBawaan($k);
        }
        $baru = $k->mapel()->get();
        $sepadan = fn ($a, $b) => collect(self::SEPADAN)->contains(fn ($p) => $p === [$a, $b] || $p === [$b, $a]);
        foreach ($lama as $x) {
            $y = $baru->firstWhere('nama', $x->nama) ?? $baru->first(fn ($y) => $sepadan($x->nama, $y->nama));
            if (! $y) {
                continue;
            }
            if (! $y->guru_id && $x->guru_id) {
                $y->update(['guru_id' => $x->guru_id]);
            }
            foreach (Nilai::where('mapel_id', $x->id)->where(fn ($q) => $q->whereNotNull('akhir')->orWhereNotNull('keterampilan'))->get() as $n) {
                $t = Nilai::firstOrNew(['anggota_id' => $n->anggota_id, 'mapel_id' => $y->id, 'semester' => $n->semester]);
                foreach (['akhir', 'keterampilan'] as $j) {
                    $t->$j ??= $n->$j === null ? null : ($kurikulum === 'k13' ? $n->$j : round($n->$j));
                }
                $t->save();
            }
            foreach (NilaiUjian::where('mapel_id', $x->id)->get() as $u) {
                NilaiUjian::firstOrCreate(['ujian_id' => $u->ujian_id, 'anggota_id' => $u->anggota_id, 'semester' => $u->semester, 'mapel_id' => $y->id], ['angka' => $u->angka]);
            }
        }
    }

    /** Mengisi pengajar yang masih kosong di kelas setingkat. Mengembalikan jumlah yang terisi. */
    public static function salinPengajar(Kelas $k): int
    {
        $guru = $k->mapel()->whereNotNull('guru_id')->pluck('guru_id', 'nama');
        $n = 0;
        foreach (Kelas::where('tahun_ajaran', $k->tahun_ajaran)->where('tingkat', $k->tingkat)->whereKeyNot($k->id)->get() as $x) {
            foreach ($x->mapel()->whereNull('guru_id')->whereIn('nama', $guru->keys())->get() as $m) {
                $m->update(['guru_id' => $guru[$m->nama]]);
                $n++;
            }
        }

        return $n;
    }
}
