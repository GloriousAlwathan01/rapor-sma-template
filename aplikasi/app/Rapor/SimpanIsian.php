<?php

namespace App\Rapor;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\NilaiUjian;
use App\Models\Pengguna;
use App\Models\Rapor;
use App\Models\StatusRapor;
use App\Models\Ujian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Menyimpan isian satu per satu, seperti yang dikirim layar:
 *   ['a' => anggota, 'm' => mapel atau null, 'k' => kolom, 'v' => isi baru, 'd' => isi yang dilihat pengguna sebelum mengubah]
 * Bila isi di server sudah berbeda dari 'd', ada orang lain yang mengubahnya. Isian itu tidak ditimpa dan hasilnya "bentrok".
 */
final class SimpanIsian
{
    private const RINCI_MERDEKA = ['pts', 'pas'];

    private const RINCI_KURTILAS = ['ph1', 'ph2', 'ph3', 'pts', 'pas', 'praktik', 'produk', 'proyek'];

    private const WALI = ['sakit' => 'sakit', 'izin' => 'izin', 'alpa' => 'alpa', 'catatan' => 'catatan', 'putusan' => 'keputusan', 'kokurikuler' => 'kokurikuler', 'sikap' => 'sikap', 'ekstrakurikuler' => 'ekstrakurikuler', 'prestasi' => 'prestasi'];

    private bool $kurtilas;

    /** @var array<string, array<string, array{0: mixed, 1: mixed}>> */
    private array $catat = [];

    private Collection $mapel;

    private Collection $ujian;

    private array $boleh = [];

    private function __construct(private readonly Pengguna $oleh, private readonly Kelas $kelas, private readonly int $semester, private readonly bool $periksa)
    {
        $this->kurtilas = $kelas->kurikulum === 'k13';
    }

    /**
     * @param  bool  $periksa  false untuk impor Excel: isi file memang dimaksudkan menggantikan
     * @return array{hasil: array, murid: array}
     */
    public static function jalankan(Pengguna $oleh, Kelas $kelas, int $semester, array $ubah, bool $periksa = true): array
    {
        return DB::transaction(fn () => (new self($oleh, $kelas, $semester, $periksa))->proses($ubah), 3);
    }

    private function proses(array $ubah): array
    {
        /* status dikunci bersama supaya rapor tidak bisa diajukan atau dikunci di tengah penyimpanan */
        StatusRapor::where(['kelas_id' => $this->kelas->id, 'semester' => $this->semester])->sharedLock()->first();
        $ids = collect($ubah)->pluck('a')->unique()->sort()->values()->all();
        AnggotaKelas::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        $this->kelas->unsetRelation('status');
        $this->mapel = $this->kelas->mapel()->with('kelas')->get()->each(fn ($m) => $m->setRelation('kelas', $this->kelas))->keyBy('id');
        $this->ujian = Ujian::all()->keyBy('id');
        $lembar = Lembar::kelas($this->kelas, $this->semester, $ids);
        $hasil = $sentuh = [];
        foreach ($ubah as $x) {
            try {
                $l = $lembar->get($x['a']) ?? throw new InvalidArgumentException('Murid ini tidak terdaftar di kelas ini pada semester ini.');
                $hasil[] = ['id' => $x['id'] ?? null] + $this->satu($l, $x, $lembar);
                $sentuh[$x['a']][$x['m'] ?? 0] = true;
            } catch (InvalidArgumentException $e) {
                $hasil[] = ['id' => $x['id'] ?? null, 'status' => 'tolak', 'galat' => $e->getMessage(), 'kini' => isset($l) && $l ? $this->kiniAman($l, $x) : null];
            }
            unset($l);
        }
        foreach ($this->catat as $kunci => $isi) {
            [$jenis, $id] = explode('|', $kunci);
            $jenis === 'm'
                ? Catat::gabung("Mengisi nilai {$this->mapel[$id]->nama} {$this->kelas->nama} semester $this->semester", $this->mapel[$id], $isi)
                : Catat::gabung("Mengisi rapor {$this->kelas->nama} semester $this->semester", $this->kelas, $isi);
        }

        return ['hasil' => $hasil, 'murid' => $this->untukLayar($lembar, $sentuh)];
    }

    private function untukLayar(Collection $lembar, array $sentuh): array
    {
        $keluar = [];
        foreach ($sentuh as $a => $mapel) {
            $l = $lembar[$a];
            $semua = isset($mapel[0]) && $this->oleh->can('lihatSemua', $this->kelas);
            foreach ($l->mapel as $m) {
                if ($semua || isset($mapel[$m->id])) {
                    $keluar[$a]['mapel'][$m->id] = $l->untukLayar($m);
                }
            }
            if ($semua) {
                $keluar[$a]['wali'] = ['kokurikuler' => $l->kokurikulerOtomatis(), 'sp' => Deskripsi::sikap($l->rapor?->sikap['sp'] ?? ''), 'so' => Deskripsi::sikap($l->rapor?->sikap['so'] ?? ''), 'saran' => $l->saranCatatan(), 'ekskul' => array_map(fn ($e) => Deskripsi::ekstrakurikuler($e['nama'] ?? '', $e['pred'] ?? ''), $l->rapor?->ekstrakurikuler ?? [])];
            }
        }

        return $keluar;
    }

    private function bolehMapel(Mapel $m): void
    {
        $this->boleh[$m->id] ??= $this->oleh->can('isi', [$m, $this->semester]);
        if (! $this->boleh[$m->id]) {
            throw new InvalidArgumentException("Nilai $m->nama tidak bisa diubah. Nilainya sudah dikirim, rapornya sudah diajukan, atau Anda bukan pengajarnya.");
        }
    }

    private function bolehWali(): void
    {
        $this->boleh['wali'] ??= $this->oleh->can('isiRapor', [$this->kelas, $this->semester]);
        if (! $this->boleh['wali']) {
            throw new InvalidArgumentException('Isian rapor hanya bisa diubah wali kelas selama rapor belum diajukan.');
        }
    }

    private function kiniAman(Lembar $l, array $x): mixed
    {
        try {
            return $this->kini($l, $x['m'] ?? null, (string) $x['k']);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function satu(Lembar $l, array $x, Collection $lembar): array
    {
        $k = (string) $x['k'];
        $m = isset($x['m']) ? ($l->mapel->firstWhere('id', $x['m']) ?? throw new InvalidArgumentException('Murid ini tidak mengikuti mapel itu.')) : null;
        $ujian = str_starts_with($k, 'ujian:') ? $this->ujian->get((int) substr($k, 6)) : null;
        $olehWali = $ujian ? $ujian->pengisi === 'wali' : ! $m;
        $olehWali ? $this->bolehWali() : $this->bolehMapel($m ?? throw new InvalidArgumentException('Mapelnya belum disebutkan.'));
        $kini = $this->kini($l, $m?->id, $k);
        $v = $this->rapikan($l, $m, $k, $x['v'] ?? null);
        if (self::sama($kini, $v)) {
            return ['status' => 'ok', 'v' => $v];
        }
        if ($this->periksa && ! self::sama($kini, self::seragam($x['d'] ?? null))) {
            $baris = $m && ! $olehWali ? $l->nilai->get($m->id) : $l->rapor;

            return ['status' => 'bentrok', 'kini' => $kini, 'oleh' => $baris?->diubah_oleh ? Pengguna::find($baris->diubah_oleh)?->nama : null, 'waktu' => $baris?->updated_at?->format('H.i')];
        }
        $sebelum = $m ? $l->hasilRincian($m) : null;
        $this->tulis($l, $m, $k, $v, $ujian);
        /* dimuat ulang supaya hitungan berikutnya memakai isi terbaru */
        $baru = Lembar::kelas($this->kelas, $this->semester, [$l->anggota->id])->first();
        if ($m && in_array($k, ['akhir', 'keterampilan', 'deskripsi', 'deskripsi_keterampilan', 'tanda'], true) === false) {
            $n = $baru->nilai->get($m->id);
            foreach ($baru->hasilRincian($m) as $j => $h) {
                if ($n && ($h !== null || $sebelum[$j] !== null)) {
                    $n->$j = $h;
                }
            }
            $n?->isDirty() && $n->save();
        } elseif (! $m && ($ujian?->dihitung || ($baru->aturan->hadir['p'] && in_array($k, ['sakit', 'izin', 'alpa'], true)))) {
            HitungUlang::lembar($baru);
        }
        $lembar[$l->anggota->id] = $baru;
        $this->catat[$m && ! $olehWali ? "m|$m->id" : 'k|0'][$l->anggota->murid->nama.', '.$this->label($m, $k, $ujian, $olehWali)] = [$this->ringkas($kini), $this->ringkas($v)];

        return ['status' => 'ok', 'v' => $v];
    }

    private function label(?Mapel $m, string $k, ?Ujian $u, bool $wali): string
    {
        return match (true) {
            (bool) $u => $u->nama.($m && $wali ? " $m->nama" : ''),
            str_starts_with($k, 'tp:') => 'TP '.($m->tujuan->search(fn ($t) => $t->id === (int) substr($k, 3)) + 1),
            in_array($k, ['pts', 'pas', 'ph1', 'ph2', 'ph3'], true) => strtoupper($k),
            $k === 'akhir' => 'nilai akhir', $k === 'tanda' => 'tanda materi', $k === 'deskripsi_keterampilan' => 'deskripsi keterampilan',
            default => self::WALI[$k] ?? $k,
        };
    }

    private function ringkas(mixed $v): mixed
    {
        return is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v;
    }

    /** Isi yang tersimpan sekarang, dalam bentuk yang sama dengan yang dikirim layar. */
    private function kini(Lembar $l, ?int $mapel, string $k): mixed
    {
        $n = $mapel ? $l->nilai->get($mapel) : null;
        $r = $l->rapor;

        return self::seragam(match (true) {
            str_starts_with($k, 'ujian:') => $l->angkaUjian((int) substr($k, 6), $mapel ?? 0),
            str_starts_with($k, 'tp:') => $n?->tp->firstWhere('tujuan_pembelajaran_id', (int) substr($k, 3))?->angka,
            $k === 'tanda' => $n?->tanda_tp,
            in_array($k, ['akhir', 'keterampilan', 'deskripsi', 'deskripsi_keterampilan', ...self::RINCI_KURTILAS], true) => $n?->$k,
            isset(self::WALI[$k]) => $r?->$k,
            default => throw new InvalidArgumentException('Kolom ini tidak dikenal.'),
        });
    }

    private function angka(mixed $v): ?float
    {
        $v = is_string($v) ? trim(str_replace(',', '.', $v)) : $v;
        if ($v === null || $v === '') {
            return null;
        }
        if (! is_numeric($v) || $v < 0 || $v > 100) {
            throw new InvalidArgumentException('Nilai harus angka 0 sampai 100.');
        }

        return $this->kurtilas ? floor($v * 10 + 0.5) / 10 : floor($v + 0.5);
    }

    private static function teks(mixed $v, int $maks): string
    {
        $v = trim(str_replace("\r\n", "\n", is_scalar($v) ? (string) $v : ''));
        if (mb_strlen($v) > $maks) {
            throw new InvalidArgumentException("Teks terlalu panjang, paling banyak $maks huruf.");
        }

        return $v;
    }

    private function rapikan(Lembar $l, ?Mapel $m, string $k, mixed $v): mixed
    {
        if (str_starts_with($k, 'ujian:')) {
            $u = $this->ujian->get((int) substr($k, 6)) ?? throw new InvalidArgumentException('Ujian ini sudah dihapus admin.');
            if (($u->cakupan === 'umum') !== ($m === null)) {
                throw new InvalidArgumentException('Cakupan ujian ini sudah diubah admin. Muat ulang halaman.');
            }

            return $this->angka($v);
        }
        if (! $m) {
            return $this->rapikanWali($k, $v);
        }
        if (str_starts_with($k, 'tp:')) {
            if (! $l->tujuan($m)->contains('id', (int) substr($k, 3))) {
                throw new InvalidArgumentException('Tujuan pembelajaran ini sudah dihapus. Muat ulang halaman.');
            }

            return $this->angka($v);
        }
        if ($k === 'akhir' || ($k === 'keterampilan' && $this->kurtilas)) {
            if ($l->hasilRincian($m)[$k] !== null) {
                throw new InvalidArgumentException('Nilai ini dihitung dari rinciannya. Ubah rinciannya, atau kosongkan dulu.');
            }

            return $this->angka($v);
        }
        if (in_array($k, $this->kurtilas ? self::RINCI_KURTILAS : self::RINCI_MERDEKA, true)) {
            return $this->angka($v);
        }
        if ($k === 'deskripsi' || ($k === 'deskripsi_keterampilan' && $this->kurtilas)) {
            return self::teks($v, 2000) ?: null;
        }
        if ($k === 'tanda' && ! $this->kurtilas) {
            $tp = $l->tujuan($m)->pluck('isi')->all();
            $ambil = fn ($j) => array_values(array_intersect($tp, array_filter((array) ($v[$j] ?? []), 'is_string')));
            $t = ['k' => $ambil('k'), 'p' => array_values(array_diff($ambil('p'), $ambil('k')))];

            return $t['k'] || $t['p'] ? $t : null;
        }
        throw new InvalidArgumentException('Kolom ini tidak dikenal.');
    }

    private function rapikanWali(string $k, mixed $v): mixed
    {
        $daftar = fn ($maks) => is_array($v) && count($v) <= $maks ? array_values(array_filter($v, 'is_array')) : throw new InvalidArgumentException("Paling banyak $maks baris.");
        $bebas = fn ($x, $maks) => isset($x) ? self::teks($x, $maks) : null;
        switch ($k) {
            case 'sakit': case 'izin': case 'alpa':
                $v = is_string($v) ? trim($v) : $v;
                if ($v === null || $v === '') {
                    return null;
                }

                return is_numeric($v) && (int) $v == $v && $v >= 0 && $v <= 200 ? (int) $v : throw new InvalidArgumentException('Isi dengan jumlah hari, 0 sampai 200.');
            case 'catatan': return self::teks($v, 2000) ?: null;
            case 'putusan':
                return ($v === null || $v === '') ? null : ($this->semester === 2 && in_array($v, Lembar::pilihanPutusan($this->kelas->tingkat), true) ? $v : throw new InvalidArgumentException('Pilihan keputusan tidak dikenal.'));
            case 'kokurikuler':
                $d = array_column(Acuan::ambil('dimensi'), 0);
                $baik = array_values(array_intersect($d, (array) ($v['baik'] ?? [])));

                return self::seragam(['baik' => $baik, 'perlu' => array_values(array_diff(array_intersect($d, (array) ($v['perlu'] ?? [])), $baik)), 'teks' => $bebas($v['teks'] ?? null, 2000) ?: null, 'tema' => self::teks($v['tema'] ?? '', 200)]);
            case 'sikap':
                $p = fn ($x) => in_array($x, ['A', 'B', 'C', 'D'], true) ? $x : '';

                return self::seragam(['sp' => $p($v['sp'] ?? ''), 'so' => $p($v['so'] ?? ''), 'spT' => $bebas($v['spT'] ?? null, 1000) ?: null, 'soT' => $bebas($v['soT'] ?? null, 1000) ?: null]);
            case 'ekstrakurikuler':
                return self::seragam(array_values(array_filter(array_map(fn ($e) => ['nama' => self::teks($e['nama'] ?? '', 100), 'pred' => in_array($e['pred'] ?? '', Acuan::ambil('predikat'), true) ? $e['pred'] : '', 'ket' => $bebas($e['ket'] ?? null, 500) ?: null], $daftar(10)), fn ($e) => $e['nama'] !== '')));
            case 'prestasi':
                return self::seragam(array_values(array_filter(array_map(fn ($e) => ['nama' => self::teks($e['nama'] ?? '', 200), 'ket' => self::teks($e['ket'] ?? '', 200)], $daftar(20)), fn ($e) => $e['nama'] !== '')));
        }
        throw new InvalidArgumentException('Kolom ini tidak dikenal.');
    }

    private function tulis(Lembar $l, ?Mapel $m, string $k, mixed $v, ?Ujian $u): void
    {
        $a = $l->anggota->id;
        $induk = $m && ! ($u && $u->pengisi === 'wali')
            ? Nilai::firstOrNew(['anggota_id' => $a, 'mapel_id' => $m->id, 'semester' => $this->semester])
            : Rapor::firstOrNew(['anggota_id' => $a, 'semester' => $this->semester]);
        $induk->diubah_oleh = $this->oleh->id;
        $induk->updated_at = now();
        if ($u) {
            $induk->save();
            $kunci = ['ujian_id' => $u->id, 'anggota_id' => $a, 'semester' => $this->semester, 'mapel_id' => $m->id ?? 0];
            $v === null ? NilaiUjian::where($kunci)->delete() : NilaiUjian::updateOrCreate($kunci, ['angka' => $v]);
            /* nilai mapel tetap butuh barisnya supaya ikut dihitung */
        } elseif (str_starts_with($k, 'tp:')) {
            $induk->save();
            $kunci = ['nilai_id' => $induk->id, 'tujuan_pembelajaran_id' => (int) substr($k, 3)];
            $v === null ? NilaiTp::where($kunci)->delete() : NilaiTp::updateOrCreate($kunci, ['angka' => $v]);
        } else {
            $kolom = $k === 'tanda' ? 'tanda_tp' : $k;
            $induk->$kolom = $kolom === 'putusan' ? (string) $v : $v;
            $induk->save();
        }
    }

    /** Kosong selalu null, angka selalu pecahan, dan susunan bawaan yang belum diisi dianggap kosong. */
    private static function seragam(mixed $v): mixed
    {
        if (is_array($v)) {
            $v = array_is_list($v) ? array_map(self::seragamBaris(...), $v) : self::seragamBaris($v);

            return array_filter(array_is_list($v) ? $v : array_values($v), fn ($x) => $x !== null && $x !== '' && $x !== []) === [] ? null : $v;
        }

        return $v === '' ? null : (is_int($v) || is_float($v) ? (float) $v : $v);
    }

    private static function seragamBaris(mixed $x): mixed
    {
        if (! is_array($x) || array_is_list($x)) {
            return $x;
        }
        ksort($x);

        return array_map(fn ($y) => $y === '' ? null : $y, $x);
    }

    private static function sama(mixed $a, mixed $b): bool
    {
        [$a, $b] = [self::seragam($a), self::seragam($b)];
        if (is_float($a) && (is_numeric($b) || is_float($b))) {
            return abs($a - (float) $b) < 0.001;
        }
        $isi = fn ($x) => is_array($x) && ! array_is_list($x) ? array_filter($x, fn ($y) => $y !== null && $y !== []) : (is_array($x) ? array_map(fn ($y) => is_array($y) ? array_filter($y, fn ($z) => $z !== null) : $y, $x) : $x);

        return $isi($a) === $isi($b);
    }
}
