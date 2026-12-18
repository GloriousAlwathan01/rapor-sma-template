<?php

namespace App\Rapor;

use App\Models\CatatanPerubahan;
use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Catatan siapa mengubah apa dan kapan. Kata sandi dan foto tidak pernah ikut dicatat. */
final class Catat
{
    private const RAHASIA = ['kata_sandi', 'remember_token', 'foto', 'logo', 'created_at', 'updated_at', 'terakhir_masuk'];

    public static function tulis(string $tindakan, ?Model $objek = null, array $sebelum = [], array $sesudah = [], ?Pengguna $oleh = null): void
    {
        $oleh ??= Auth::user();
        CatatanPerubahan::create([
            'pengguna_id' => $oleh?->id, 'nama_pengguna' => $oleh?->nama ?? 'Sistem', 'tindakan' => mb_substr($tindakan, 0, 500),
            'objek' => $objek?->getTable() ?? '', 'objek_id' => $objek?->getKey(),
            'sebelum' => self::bersih($sebelum), 'sesudah' => self::bersih($sesudah), 'waktu' => now(),
        ]);
    }

    /** Menyimpan model lalu mencatat hanya kolom yang berubah. */
    public static function simpan(Model $m, string $tindakan): void
    {
        $baru = ! $m->exists;
        $lama = $baru ? [] : array_intersect_key($m->getRawOriginal(), $m->getDirty());
        $ubah = $m->getDirty();
        $m->save();
        if ($ubah) {
            self::tulis($tindakan, $m, $lama, $ubah);
        }
    }

    /**
     * Isian tersimpan otomatis setiap beberapa detik, jadi perubahan orang yang sama dalam 10 menit digabung satu catatan.
     *
     * @param  array<string, array{0: mixed, 1: mixed}>  $ubah  nama isian => [sebelum, sesudah]
     */
    public static function gabung(string $tindakan, Model $objek, array $ubah): void
    {
        if (! $ubah) {
            return;
        }
        $pendek = fn ($v) => is_string($v) ? mb_substr($v, 0, 120) : $v;
        $ubah = array_map(fn ($x) => array_map($pendek, $x), $ubah);
        $c = CatatanPerubahan::where(['pengguna_id' => Auth::id(), 'tindakan' => $tindakan, 'objek' => $objek->getTable(), 'objek_id' => $objek->getKey()])->where('waktu', '>', now()->subMinutes(10))->latest('id')->first();
        if (! $c || count($c->sesudah ?? []) > 400) {
            self::tulis($tindakan, $objek, array_map(fn ($x) => $x[0], $ubah), array_map(fn ($x) => $x[1], $ubah));

            return;
        }
        $c->update(['sebelum' => ($c->sebelum ?? []) + array_map(fn ($x) => $x[0], $ubah), 'sesudah' => array_replace($c->sesudah ?? [], array_map(fn ($x) => $x[1], $ubah))]);
    }

    private static function bersih(array $x): ?array
    {
        return array_diff_key($x, array_flip(self::RAHASIA)) ?: null;
    }
}
