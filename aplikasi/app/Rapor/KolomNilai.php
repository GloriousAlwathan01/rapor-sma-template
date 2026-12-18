<?php

namespace App\Rapor;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Ujian;
use Illuminate\Support\Collection;

/** Kolom tabel nilai. Murid dikelompokkan bila TP-nya dibedakan per agama, karena kolomnya berbeda. */
final class KolomNilai
{
    /** @return Collection<int, array{kunci: string, lembar: Collection, kolom: array}> */
    public static function kelompok(Kelas $k, Mapel $m, int $s): Collection
    {
        $ujian = Ujian::where('pengisi', 'guru')->where('cakupan', 'mapel')->orderBy('id')->get();
        $semua = Lembar::kelas($k, $s);
        $l = $semua->filter(fn ($l) => $l->mapel->contains('id', $m->id));
        $grup = $l->groupBy(fn ($x) => $x->tujuan($x->mapel->firstWhere('id', $m->id))->first()?->agama ?? '', true);

        return $grup->map(fn ($g, $kunci) => ['kunci' => (string) $kunci, 'lembar' => $g, 'kolom' => self::kolom($g->first(), $g->first()->mapel->firstWhere('id', $m->id), $ujian)])->values();
    }

    private static function kolom(Lembar $l, Mapel $m, Collection $ujian): array
    {
        $x = fn ($k, $label, $judul, $p = true, $hasil = false, $excel = null) => compact('k', 'label', 'judul', 'p', 'hasil') + ['excel' => $excel ?? $label];
        $u = $ujian->map(fn ($u) => $x("ujian:$u->id", $u->nama, $u->nama, $u->dihitung))->all();
        if ($l->kurtilas) {
            $h = $l->aturan->pengetahuan;
            $bila = ' (isi hanya bila tanpa rincian)';
            if (! $l->rinci()) {
                return [$x('akhir', 'Pengetahuan', 'Nilai akhir pengetahuan', hasil: true), $x('keterampilan', 'Keterampilan', 'Nilai akhir keterampilan', hasil: true)];
            }

            return [$x('ph1', 'PH 1', 'Penilaian harian 1', $h['ph']['p']), $x('ph2', 'PH 2', 'Penilaian harian 2', $h['ph']['p']), $x('ph3', 'PH 3', 'Penilaian harian 3', $h['ph']['p']), $x('pts', 'PTS', 'Penilaian tengah semester', $h['pts']['p']), $x('pas', 'PAS', 'Penilaian akhir semester', $h['pas']['p']), ...$u, $x('akhir', 'Pengetahuan', 'Nilai akhir pengetahuan', hasil: true, excel: 'Pengetahuan'.$bila),
                $x('praktik', 'Praktik', 'Nilai praktik'), $x('produk', 'Produk', 'Nilai produk'), $x('proyek', 'Proyek', 'Nilai proyek'), $x('keterampilan', 'Keterampilan', 'Nilai akhir keterampilan', hasil: true, excel: 'Keterampilan'.$bila)];
        }
        $h = $l->aturan->merdeka;

        return [...$l->tujuan($m)->values()->map(fn ($t, $i) => $x("tp:$t->id", 'TP '.($i + 1), $t->isi, $h['tp']['p'], excel: 'TP '.($i + 1).": $t->isi"))->all(), $x('pts', 'PTS', 'Penilaian atau sumatif tengah semester', $h['sts']['p']), $x('pas', 'PAS', 'Penilaian atau sumatif akhir semester', $h['sas']['p']), ...$u, $x('akhir', 'Nilai akhir', 'Nilai akhir di rapor', hasil: true, excel: 'Nilai akhir (isi hanya bila tanpa rincian)')];
    }

    public static function ambil(Lembar $l, Mapel $m, string $k): ?float
    {
        $n = $l->nilai->get($m->id);

        return match (true) {
            str_starts_with($k, 'tp:') => $n?->tp->firstWhere('tujuan_pembelajaran_id', (int) substr($k, 3))?->angka,
            str_starts_with($k, 'ujian:') => $l->angkaUjian((int) substr($k, 6), $m->id),
            default => $n?->$k,
        };
    }

    public static function tulis(?float $v): string
    {
        return $v === null ? '' : str_replace('.', ',', (string) round($v, 1));
    }

    /** "TP 50%, PTS 17%, PAS 33%" bila semua jenis terisi. */
    public static function rumus(Aturan $a, bool $kurtilas): string
    {
        $j = $kurtilas ? ['ph' => 'PH', 'pts' => 'PTS', 'pas' => 'PAS'] : ['tp' => 'TP', 'sts' => 'PTS', 'sas' => 'PAS'];
        $x = collect($kurtilas ? $a->pengetahuan : $a->merdeka)->map(fn ($v, $k) => [$j[$k], $v['p'], $v['b']])->values()
            ->merge(Ujian::orderBy('id')->get()->map(fn ($u) => [$u->nama, $u->dihitung, $u->bobot]))->push(['Kehadiran', $a->hadir['p'], $a->hadir['b']])->filter(fn ($v) => $v[1]);
        $t = $x->sum(fn ($v) => $v[2]);

        return $x->map(fn ($v) => $v[0].' '.($t ? round($v[2] / $t * 100) : 0).'%')->implode(', ');
    }
}
