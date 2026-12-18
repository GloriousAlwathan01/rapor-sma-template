<?php

namespace App\Rapor;

use App\Models\AnggotaKelas;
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
use App\Models\Ujian;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Memindahkan file cadangan dari versi demo (menu Data sekolah, Unduh cadangan) ke database. */
final class PindahData
{
    public const IDENTITAS = ['nama' => 'nama', 'nis' => 'nis', 'jk' => 'jenis_kelamin', 'tempat' => 'tempat_lahir', 'agama' => 'agama', 'status' => 'status_keluarga', 'anakKe' => 'anak_ke', 'alamat' => 'alamat', 'telp' => 'telepon', 'asal' => 'sekolah_asal', 'terimaKelas' => 'diterima_kelas', 'ayah' => 'ayah', 'ibu' => 'ibu', 'kerjaAyah' => 'pekerjaan_ayah', 'kerjaIbu' => 'pekerjaan_ibu', 'alamatOrtu' => 'alamat_ortu', 'telpOrtu' => 'telepon_ortu', 'waliMurid' => 'wali', 'alamatWali' => 'alamat_wali', 'telpWali' => 'telepon_wali', 'kerjaWali' => 'pekerjaan_wali'];

    public const SEKOLAH = ['nama' => 'nama', 'npsn' => 'npsn', 'alamat' => 'alamat', 'desa' => 'desa', 'kec' => 'kecamatan', 'kota' => 'kota', 'prov' => 'provinsi', 'pos' => 'kode_pos', 'telp' => 'telepon', 'web' => 'situs', 'email' => 'email', 'kementerian' => 'kementerian'];

    private array $guru = [];

    private array $mapel = [];

    private array $tp = [];

    private array $ujian = [];

    /** @return array{jumlah: array<string, int>, akun: array<int, array{nama: string, nama_pengguna: string, sandi: string}>} */
    public function jalankan(array $o, ?string $sandi = null): array
    {
        if (($o['app'] ?? '') !== 'raporsma' || ! isset($o['sekolah'], $o['kelas'], $o['siswa'])) {
            throw new InvalidArgumentException('File ini bukan cadangan aplikasi rapor.');
        }
        if (Kelas::exists() || Murid::exists()) {
            throw new InvalidArgumentException('Database sudah berisi kelas atau murid. Pemindahan hanya untuk database yang masih kosong.');
        }

        return KunciRapor::ini()->lewati(fn () => DB::transaction(function () use ($o, $sandi) {
            $this->sekolah($o['sekolah'], $o['tampilan'] ?? null);
            $akun = $this->guru($o['guru'] ?? [], $o['foto'] ?? [], $sandi);
            foreach ($o['kelas'] as $k) {
                $this->kelas($k, array_filter($o['siswa'], fn ($m) => $m['kelasId'] === $k['id']), $o['foto'] ?? []);
            }

            foreach (StatusRapor::where('status', 'dikunci')->with('kelas')->get() as $st) {
                Cetakan::bekukan($st);
            }

            return ['jumlah' => ['guru' => count($this->guru), 'kelas' => Kelas::count(), 'murid' => Murid::count(), 'nilai' => Nilai::count()], 'akun' => $akun];
        }));
    }

    private function sekolah(array $s, ?array $tampilan): void
    {
        $isi = [];
        foreach (self::SEKOLAH as $dari => $ke) {
            $isi[$ke] = (string) ($s[$dari] ?? '');
        }
        $h = $s['hitung'];
        Sekolah::query()->delete();
        Sekolah::create($isi + ['logo' => ($s['logo'] ?? '') ?: null, 'kurikulum' => $s['kurikulum'] ?? 'merdeka', 'tampilan' => $tampilan, 'aturan' => Aturan::dari([
            'batas' => ['sb' => $s['sb'], 'baik' => $s['baik'], 'kktp' => $s['kktp'], 'intensif' => $s['intensif']], 'kurtilas' => $s['kur13'],
            'merdeka' => $h['merdeka'], 'pengetahuan' => $h['k13'], 'hadir' => $h['hadir'],
            'lain' => ['wali_isi' => (bool) ($s['waliIsi'] ?? true), 'kertas' => $s['kertas'] ?? 'a4', 'ekstrakurikuler' => $s['ekskul'] ?? []],
        ])->keArray()]);
        KepalaSekolah::query()->delete();
        foreach ($s['pimpinan'] ?? [] as $p) {
            if ($p['nama'] !== '') {
                KepalaSekolah::create(['nama' => $p['nama'], 'nip' => $p['nip'], 'mulai' => $p['mulai'] ?: null]);
            }
        }
        foreach ($h['ujian'] ?? [] as $u) {
            $this->ujian[$u['id']] = Ujian::create(['nama' => $u['nama'], 'pengisi' => $u['isi'], 'cakupan' => $u['cakup'], 'dihitung' => $u['p'], 'bobot' => $u['b']])->id;
        }
    }

    private function guru(array $guru, array $foto, ?string $sandi): array
    {
        $akun = [];
        foreach ($guru as $g) {
            $dasar = $nama = $g['username'] ?? Str::slug(Str::before($g['nama'], ','), '.');
            for ($i = 2; Pengguna::where('nama_pengguna', $nama)->exists(); $i++) {
                $nama = $dasar.$i;
            }
            $s = $sandi ?? Str::lower(Str::random(4).'-'.Str::random(4).'-'.Str::random(4));
            $p = new Pengguna(['nama' => $g['nama'], 'nama_pengguna' => $nama, 'nip' => trim($g['nip'] ?? '', ' -') ?: null, 'kata_sandi' => $s, 'wajib_ganti_sandi' => true, 'foto' => $foto[$g['id']] ?? null]);
            $p->admin = (bool) ($g['admin'] ?? false);
            $p->save();
            $this->guru[$g['id']] = $p->id;
            $akun[] = ['nama' => $p->nama, 'nama_pengguna' => $nama, 'sandi' => $s];
        }

        return $akun;
    }

    private function kelas(array $k, array $siswa, array $foto): void
    {
        $x = Kelas::create(['tahun_ajaran' => $k['tahun'], 'nama' => $k['nama'], 'tingkat' => $k['tingkat'], 'kurikulum' => $k['format'] ?? 'merdeka', 'jurusan' => $k['jurusan'] ?? '', 'wali_id' => $this->guru[$k['waliId'] ?? ''] ?? null]);
        foreach ([1, 2] as $s) {
            StatusRapor::create(['kelas_id' => $x->id, 'semester' => $s, 'status' => $k['status'][$s] ?? 'draf', 'alasan_kembali' => $k['balik'][$s] ?? '', 'tanggal_rapor' => ($k['tanggal'][$s] ?? '') ?: null, 'tema_kokurikuler' => $k['tema'][$s] ?? '']);
        }
        foreach ([$x->kunciKurikulum() => $k['mapel']] + ($k['arsip'] ?? []) as $kunci => $daftar) {
            foreach (array_values($daftar) as $i => $m) {
                $this->mapel($x, $kunci, $i, $m);
            }
        }
        foreach ($k['kirim'] ?? [] as $s => $isi) {
            foreach ($isi as $id => $kr) {
                if (isset($this->mapel[$id])) {
                    KirimanNilai::create(['mapel_id' => $this->mapel[$id], 'semester' => $s, 'oleh' => $this->guru[$kr['oleh'] ?? ''] ?? null, 'dikirim_pada' => Carbon::createFromTimestampMs($kr['t'])]);
                }
            }
        }
        foreach ($siswa as $m) {
            $isi = ['tanggal_lahir' => ($m['lahir'] ?? '') ?: null, 'diterima_tanggal' => ($m['terimaTgl'] ?? '') ?: null, 'foto' => $foto[$m['id']] ?? null];
            foreach (self::IDENTITAS as $dari => $ke) {
                $isi[$ke] = (string) ($m[$dari] ?? '');
            }
            $nisn = ($m['nisn'] ?? '') ?: null;
            $murid = $nisn ? Murid::firstOrCreate(['nisn' => $nisn], $isi) : Murid::create($isi);
            $a = AnggotaKelas::create(['kelas_id' => $x->id, 'murid_id' => $murid->id]);
            foreach ($m['sem'] ?? [] as $s => $d) {
                $this->semester($a, (int) $s, $d, ($k['format'] ?? '') === 'k13');
            }
            MapelPilihan::lanjutkan($a->id);
        }
    }

    private function mapel(Kelas $x, string $kunci, int $urutan, array $m): void
    {
        $id = $this->mapel[$m['id']] = Mapel::create(['kelas_id' => $x->id, 'nama' => $m['nama'], 'kelompok' => $m['kel'], 'kurikulum' => $kunci, 'agama' => (bool) ($m['agama'] ?? false), 'urutan' => $urutan, 'guru_id' => $this->guru[$m['guruId'] ?? ''] ?? null])->id;
        foreach (['' => $m['tp'] ?? []] + ($m['tpAgama'] ?? []) as $agama => $per) {
            foreach ($per as $s => $tp) {
                foreach (array_values($tp) as $i => $t) {
                    $this->tp[$m['id']][$s][$t] ??= TujuanPembelajaran::create(['mapel_id' => $id, 'semester' => $s, 'agama' => $agama, 'urutan' => $i, 'isi' => $t])->id;
                }
            }
        }
    }

    private function semester(AnggotaKelas $a, int $s, array $d, bool $kurtilas): void
    {
        $angka = fn ($v) => $v === '' || $v === null ? null : (float) $v;
        $kunci = array_unique(array_map('strval', array_merge(array_keys($d['nilai'] ?? []), array_keys($d['ket'] ?? []), array_keys($d['sum'] ?? []), array_keys($d['sum13'] ?? []), array_keys($d['tp'] ?? []), array_map(fn ($x) => Str::before($x, '#'), array_keys($d['desk'] ?? [])))));
        foreach ($kunci as $id) {
            if (! isset($this->mapel[$id])) {
                continue;
            }
            $x = $d['sum'][$id] ?? [];
            $y = $d['sum13'][$id] ?? [];
            $n = Nilai::create(['anggota_id' => $a->id, 'mapel_id' => $this->mapel[$id], 'semester' => $s, 'akhir' => $angka($d['nilai'][$id] ?? null), 'keterampilan' => $angka($d['ket'][$id] ?? null),
                'ph1' => $angka($y['ph1'] ?? null), 'ph2' => $angka($y['ph2'] ?? null), 'ph3' => $angka($y['ph3'] ?? null), 'pts' => $angka($y['pts'] ?? $x['sts'] ?? null), 'pas' => $angka($y['pas'] ?? $x['sas'] ?? null),
                'praktik' => $angka($y['prk'] ?? null), 'produk' => $angka($y['prd'] ?? null), 'proyek' => $angka($y['pry'] ?? null), 'deskripsi' => $d['desk'][$id] ?? null, 'deskripsi_keterampilan' => $d['desk']["$id#k"] ?? null, 'tanda_tp' => ($d['tp'][$id] ?? []) ?: null]);
            foreach ($x['tp'] ?? [] as $t => $v) {
                if ($angka($v) !== null && isset($this->tp[$id][$s][$t])) {
                    NilaiTp::create(['nilai_id' => $n->id, 'tujuan_pembelajaran_id' => $this->tp[$id][$s][$t], 'angka' => $v]);
                }
            }
        }
        foreach ($d['ujian'] ?? [] as $u => $isi) {
            foreach ($isi as $m => $v) {
                if (isset($this->ujian[$u]) && ($m === 'umum' || isset($this->mapel[$m]))) {
                    NilaiUjian::create(['ujian_id' => $this->ujian[$u], 'anggota_id' => $a->id, 'semester' => $s, 'mapel_id' => $m === 'umum' ? 0 : $this->mapel[$m], 'angka' => $v]);
                }
            }
        }
        foreach ($d['pilihan'] ?? [] as $m) {
            if (isset($this->mapel[$m])) {
                MapelPilihan::create(['anggota_id' => $a->id, 'mapel_id' => $this->mapel[$m], 'semester' => $s]);
            }
        }
        $hari = fn ($v) => $v === '' || $v === null ? null : (int) $v;
        Rapor::create(['anggota_id' => $a->id, 'semester' => $s, 'sakit' => $hari($d['absen']['s'] ?? null), 'izin' => $hari($d['absen']['i'] ?? null), 'alpa' => $hari($d['absen']['a'] ?? null), 'catatan' => $d['catatan'] ?? '', 'putusan' => $d['putusan'] ?? '', 'kokurikuler' => $d['koku'] ?? null, 'sikap' => $kurtilas ? ($d['sikap'] ?? null) : null, 'ekstrakurikuler' => $d['ekskul'] ?? [], 'prestasi' => $d['prestasi'] ?? []]);
    }
}
