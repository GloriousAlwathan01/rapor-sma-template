<?php

namespace App\Rapor;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MapelPilihan;
use App\Models\Nilai;
use App\Models\Rapor;
use App\Models\Sekolah;
use App\Models\Ujian;
use Illuminate\Support\Collection;

/** Isi rapor satu murid di satu semester: nilai, deskripsi, kegiatan, dan apa yang masih kurang. */
final class Lembar
{
    public readonly bool $kurtilas;

    private readonly Hitung $hitung;

    private readonly Deskripsi $kalimat;

    /**
     * @param  Collection<int, Mapel>  $mapel  mapel yang diikuti murid ini
     * @param  Collection<int, Nilai>  $nilai  per mapel_id
     * @param  Collection<int, Ujian>  $ujian  per id
     */
    private function __construct(
        public readonly Kelas $kelas,
        public readonly AnggotaKelas $anggota,
        public readonly int $semester,
        public readonly Aturan $aturan,
        public readonly Collection $mapel,
        public readonly Collection $nilai,
        public readonly ?Rapor $rapor,
        private readonly Collection $nilaiUjian,
        private readonly Collection $ujian,
        private readonly string $temaKelas,
    ) {
        $this->kurtilas = $kelas->kurikulum === 'k13';
        $this->hitung = new Hitung($aturan);
        $this->kalimat = new Deskripsi($aturan);
    }

    /** @return Collection<int, self> per anggota_id, urut nama */
    public static function kelas(Kelas $k, int $s, ?array $hanya = null): Collection
    {
        $aturan = Sekolah::firstOrFail()->aturanNilai();
        $mapel = $k->mapel()->with(['tujuan' => fn ($q) => $q->where('semester', $s), 'guru:id,nama'])->get();
        $ujian = Ujian::orderBy('id')->get()->keyBy('id');
        $tema = $k->status()->where('semester', $s)->value('tema_kokurikuler') ?? '';
        $anggota = $k->anggotaPada($s)->when($hanya !== null, fn ($q) => $q->whereIn('id', $hanya))->with(['murid',
            'nilai' => fn ($q) => $q->where('semester', $s)->whereIn('mapel_id', $mapel->pluck('id'))->with('tp'),
            'nilaiUjian' => fn ($q) => $q->where('semester', $s), 'rapor' => fn ($q) => $q->where('semester', $s)])->get();
        $pilihan = MapelPilihan::where('semester', $s)->whereIn('anggota_id', $anggota->pluck('id'))->get()->groupBy('anggota_id');

        return $anggota->sortBy(fn ($a) => mb_strtolower($a->murid->nama))->mapWithKeys(fn ($a) => [$a->id => new self($k, $a, $s, $aturan,
            $mapel->filter(fn ($m) => $m->kelompok !== 'pilihan' || ($pilihan[$a->id] ?? collect())->contains('mapel_id', $m->id))->values(),
            $a->nilai->keyBy('mapel_id'), $a->rapor->first(), $a->nilaiUjian, $ujian, $tema)]);
    }

    public function rinci(): bool
    {
        return ! $this->kurtilas || $this->aturan->kurtilas['cara'] === 'rinci';
    }

    public function namaMapel(Mapel $m): string
    {
        return $m->agama ? self::namaAgama($this->anggota->murid->agama) : $m->nama;
    }

    public static function namaAgama(?string $a): string
    {
        return match ($a) {
            null, '' => 'Pendidikan Agama dan Budi Pekerti',
            'Kepercayaan' => 'Pendidikan Kepercayaan terhadap Tuhan Yang Maha Esa dan Budi Pekerti',
            default => "Pendidikan Agama $a dan Budi Pekerti",
        };
    }

    /** TP khusus agama murid didahulukan, sisanya memakai TP umum. */
    public function tujuan(Mapel $m): Collection
    {
        if ($this->kurtilas) {
            return collect();
        }
        $agama = $m->agama ? (string) $this->anggota->murid->agama : '';
        $khusus = $agama !== '' ? $m->tujuan->where('agama', $agama)->values() : collect();

        return $khusus->isNotEmpty() ? $khusus : $m->tujuan->where('agama', '')->values();
    }

    private function absen(): ?array
    {
        return $this->rapor ? ['s' => $this->rapor->sakit, 'i' => $this->rapor->izin, 'a' => $this->rapor->alpa] : null;
    }

    public function angkaUjian(int $ujian, int $mapel): ?float
    {
        return $this->nilaiUjian->first(fn ($x) => $x->ujian_id === $ujian && (int) $x->mapel_id === $mapel)?->angka;
    }

    /** @return array{akhir: ?int, keterampilan: ?int} null bila belum ada rincian yang dihitung */
    public function hasilRincian(Mapel $m): array
    {
        $n = $this->nilai->get($m->id);
        if (! $n || ! $this->rinci()) {
            return ['akhir' => null, 'keterampilan' => null];
        }
        $ujian = $this->ujian->map(fn ($u) => ['dihitung' => $u->dihitung, 'bobot' => $u->bobot, 'angka' => $this->angkaUjian($u->id, $u->cakupan === 'umum' ? 0 : $m->id)])->values()->all();

        return $n->hitung($this->hitung, $this->kurtilas, $ujian, $this->absen(), $this->tujuan($m)->pluck('id')->all());
    }

    /** @return array{k: string[], p: string[]} */
    public function tanda(Mapel $m): array
    {
        $n = $this->nilai->get($m->id);
        $angka = $n?->tp->pluck('angka', 'tujuan_pembelajaran_id') ?? collect();

        return $this->kalimat->tanda($this->tujuan($m)->mapWithKeys(fn ($t) => [$t->isi => $angka[$t->id] ?? null])->all(), $n?->tanda_tp);
    }

    /** @param 'akhir'|'keterampilan' $aspek */
    public function otomatis(Mapel $m, string $aspek = 'akhir'): string
    {
        $v = $this->nilai->get($m->id)?->$aspek;
        if ($this->kurtilas) {
            return $this->kalimat->kurtilas($m->nama, $v, $aspek === 'akhir' ? 'nilai' : 'ket');
        }

        return $this->kalimat->merdeka($v, $this->tujuan($m)->pluck('isi')->all(), $this->tanda($m));
    }

    public function deskripsi(Mapel $m, string $aspek = 'akhir'): string
    {
        return $this->nilai->get($m->id)?->{$aspek === 'akhir' ? 'deskripsi' : 'deskripsi_keterampilan'} ?? $this->otomatis($m, $aspek);
    }

    public function tuntas(): int
    {
        return $this->kurtilas ? $this->aturan->kurtilas['kkm'] : $this->aturan->batas['kktp'];
    }

    public function sebutan(?float $n): string
    {
        $b = $this->aturan->batas;

        return $this->kurtilas ? $this->hitung->predikat($n) : match (true) {
            $n === null => '', $n >= $b['sb'] => 'Sangat baik', $n >= $b['baik'] => 'Baik', $n >= $b['kktp'] => 'Cukup', $n >= $b['intensif'] => 'Perlu pendampingan', default => 'Perlu bimbingan intensif',
        };
    }

    public function kokurikulerOtomatis(): string
    {
        $k = $this->rapor?->kokurikuler ?? [];

        return Deskripsi::kokurikuler($k['baik'] ?? [], $k['perlu'] ?? [], ($k['tema'] ?? '') ?: $this->temaKelas);
    }

    public function kokurikuler(): string
    {
        return $this->rapor?->kokurikuler['teks'] ?? $this->kokurikulerOtomatis();
    }

    public function temaKelas(): string
    {
        return $this->temaKelas;
    }

    /** @param 'sp'|'so' $j */
    public function sikap(string $j): string
    {
        $s = $this->rapor?->sikap ?? [];

        return $s[$j.'T'] ?? Deskripsi::sikap($s[$j] ?? '');
    }

    public static function ekstrakurikuler(array $e): string
    {
        return $e['ket'] ?? Deskripsi::ekstrakurikuler($e['nama'] ?? '', $e['pred'] ?? '');
    }

    public function terisi(): int
    {
        return $this->mapel->filter(fn ($m) => ($n = $this->nilai->get($m->id)) && $n->akhir !== null && (! $this->kurtilas || $n->keterampilan !== null))->count();
    }

    /** @return string[] bagian rapor yang belum diisi */
    public function kurang(): array
    {
        $k = [];
        if ($n = $this->mapel->count() - $this->terisi()) {
            $k[] = "$n nilai";
        }
        if ($this->kurtilas) {
            $s = $this->rapor?->sikap ?? [];
            if (! ($s['sp'] ?? '') || ! ($s['so'] ?? '')) {
                $k[] = 'sikap';
            }
        } else {
            if ($this->kelas->tingkat > 10 && ! $this->mapel->contains('kelompok', 'pilihan')) {
                $k[] = 'mapel pilihan';
            }
            if ($this->kokurikuler() === '') {
                $k[] = 'kokurikuler';
            }
        }
        if (! $this->adaKehadiran()) {
            $k[] = 'kehadiran';
        }
        if (! $this->rapor?->catatan) {
            $k[] = 'catatan';
        }

        return $k;
    }

    public function adaKehadiran(): bool
    {
        return $this->rapor && ($this->rapor->sakit !== null || $this->rapor->izin !== null || $this->rapor->alpa !== null);
    }

    /** Draf catatan wali kelas dari nilai murid. Wali kelas tetap memeriksa dan mengubahnya. */
    public function saranCatatan(): string
    {
        $isi = $this->mapel->filter(fn ($m) => $this->nilai->get($m->id)?->akhir !== null);
        $angka = $isi->flatMap(fn ($m) => array_filter([$this->nilai[$m->id]->akhir, $this->kurtilas ? $this->nilai[$m->id]->keterampilan : null], fn ($x) => $x !== null));
        if ($angka->isEmpty()) {
            return '';
        }
        $r = $angka->avg();
        $nama = strtok($this->anggota->murid->nama, ' ');
        [$sb, $baik] = $this->kurtilas ? [$this->aturan->kurtilas['a'], $this->aturan->kurtilas['b']] : [$this->aturan->batas['sb'], $this->aturan->batas['baik']];
        $t = $this->semester === 2 && str_starts_with($this->rapor->putusan ?? '', 'Naik') ? ['Selamat, Ananda naik ke kelas '.NamaKelas::ROMAWI[$this->kelas->tingkat + 1].'.'] : [];
        $t[] = match (true) {
            $r >= $sb => "Ananda $nama menunjukkan hasil belajar yang sangat baik pada semester ini. Pertahankan semangat belajarnya.",
            $r >= $baik => "Ananda $nama menunjukkan hasil belajar yang baik pada semester ini. Terus tingkatkan ketekunan agar hasilnya semakin optimal.",
            $r >= $this->tuntas() => "Ananda $nama sudah berusaha mengikuti pembelajaran dengan cukup baik. Perbanyak latihan dan jangan ragu bertanya kepada guru.",
            default => "Ananda $nama memiliki potensi untuk berkembang. Diperlukan belajar yang lebih teratur serta dukungan orang tua di rumah.",
        };
        $urut = $isi->sortByDesc(fn ($m) => $this->nilai[$m->id]->akhir)->values();
        if ($urut->count() > 1) {
            $t[] = 'Capaian tertinggi ada pada mata pelajaran '.$this->namaMapel($urut[0]).'.';
        }
        if (($rendah = $urut->filter(fn ($m) => $this->nilai[$m->id]->akhir < $this->tuntas())->take(-3))->isNotEmpty()) {
            $t[] = 'Perlu perhatian lebih pada mata pelajaran '.Deskripsi::gabung($rendah->map(fn ($m) => $this->namaMapel($m))->all()).'.';
        }
        if (($this->rapor->alpa ?? 0) > 0) {
            $t[] = 'Kehadiran perlu ditingkatkan agar tidak tertinggal pelajaran.';
        }

        return implode(' ', $t);
    }

    /** @return string[] */
    public static function pilihanPutusan(int $tingkat): array
    {
        $eja = [10 => 'sepuluh', 11 => 'sebelas', 12 => 'dua belas'];

        return $tingkat === 12 ? ['Lulus', 'Tidak lulus'] : ['Naik ke kelas '.NamaKelas::ROMAWI[$tingkat + 1].' ('.$eja[$tingkat + 1].')', 'Tinggal di kelas '.NamaKelas::ROMAWI[$tingkat]." ({$eja[$tingkat]})"];
    }

    /** Yang dibutuhkan layar setelah nilai berubah. */
    public function untukLayar(Mapel $m): array
    {
        $n = $this->nilai->get($m->id);
        $r = $this->hasilRincian($m);
        $isi = ['akhir' => ['v' => $n?->akhir, 'kunci' => $r['akhir'] !== null, 'sebutan' => $this->sebutan($n?->akhir), 'oto' => $this->otomatis($m), 'manual' => $n?->deskripsi]];
        if ($this->kurtilas) {
            $isi['keterampilan'] = ['v' => $n?->keterampilan, 'kunci' => $r['keterampilan'] !== null, 'sebutan' => $this->sebutan($n?->keterampilan), 'oto' => $this->otomatis($m, 'keterampilan'), 'manual' => $n?->deskripsi_keterampilan];
        }
        $tp = $this->tujuan($m);

        return $isi + ['tp' => $tp->pluck('isi')->all(), 'tanda' => $this->tanda($m), 'otoTanda' => $n ? $n->tp->whereIn('tujuan_pembelajaran_id', $tp->pluck('id'))->count() > 1 : false];
    }
}
