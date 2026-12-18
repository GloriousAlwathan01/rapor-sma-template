<?php

namespace App\Rapor;

use App\Models\Kelas;

/** Dipakai setelah bobot, kehadiran, atau ujian berubah. Rapor yang sudah dikunci dan nilai yang diketik langsung tidak berubah. */
final class HitungUlang
{
    public static function semua(): int
    {
        $n = 0;
        foreach (Kelas::with('status')->get() as $k) {
            foreach ([1, 2] as $s) {
                if ($k->statusSemester($s) !== 'dikunci') {
                    $n += Lembar::kelas($k, $s)->sum(fn ($l) => self::lembar($l));
                }
            }
        }

        return $n;
    }

    public static function lembar(Lembar $l): int
    {
        $ubah = 0;
        foreach ($l->mapel as $m) {
            if (! $n = $l->nilai->get($m->id)) {
                continue;
            }
            foreach ($l->hasilRincian($m) as $k => $v) {
                if ($v !== null) {
                    $n->$k = $v;
                }
            }
            $ubah += $n->isDirty() ? (int) $n->save() : 0;
        }

        return $ubah;
    }
}
