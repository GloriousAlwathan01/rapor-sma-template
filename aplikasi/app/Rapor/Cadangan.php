<?php

namespace App\Rapor;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * Cadangan seluruh isi database dalam satu berkas .jsonl.gz: baris pertama keterangan, lalu satu baris per data.
 * Bentuknya sama untuk SQLite dan MySQL, jadi data bisa dipindah dari komputer sekolah ke hosting dan sebaliknya.
 */
final class Cadangan
{
    public const JENIS = 'raporsma-cadangan';

    /** Tabel sementara yang tidak perlu dicadangkan. */
    private const KECUALI = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    /** @return array{tabel: array<string, int>, ukuran: int} */
    public static function tulis(string $file, ?string $koneksi = null): array
    {
        $db = DB::connection($koneksi);
        $tabel = array_values(array_filter(self::tabel($koneksi), fn ($t) => ! in_array($t, self::KECUALI, true)));
        sort($tabel);
        $hitung = [];
        foreach ($tabel as $t) {
            $hitung[$t] = $db->table($t)->count();
        }
        $sementara = "$file.sementara";
        $gz = gzopen($sementara, 'wb6');
        try {
            $kepala = ['jenis' => self::JENIS, 'versi' => config('rapor.versi'), 'dibuat' => now()->toIso8601String(), 'sumber' => $db->getDriverName(),
                'migrasi' => $db->table('migrations')->orderBy('id')->pluck('migration')->all(), 'tabel' => $hitung];
            gzwrite($gz, json_encode($kepala, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
            foreach ($tabel as $t) {
                $jenis = self::jenisKolom($t, $koneksi);
                $q = $db->table($t);
                $baris = isset($jenis['id']) ? $q->lazyById(500) : $q->orderBy(array_key_first($jenis))->cursor();
                foreach ($baris as $r) {
                    gzwrite($gz, json_encode(['t' => $t, 'r' => self::rapikan((array) $r, $jenis)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
                }
            }
        } finally {
            gzclose($gz);
        }
        rename($sementara, $file);

        return ['tabel' => $hitung, 'ukuran' => filesize($file)];
    }

    /** Membaca keterangan di baris pertama. */
    public static function kepala(string $file): array
    {
        $gz = @gzopen($file, 'rb');
        $k = $gz ? json_decode((string) gzgets($gz, 1 << 20), true) : null;
        $gz && gzclose($gz);
        if (($k['jenis'] ?? '') !== self::JENIS) {
            throw new InvalidArgumentException('Berkas ini bukan cadangan aplikasi rapor versi server.');
        }

        return $k;
    }

    /**
     * Mengganti seluruh isi database dengan isi cadangan. Cadangan dari versi yang lebih lama boleh, kolom yang belum ada di sana memakai nilai bawaan.
     *
     * @return array<string, int> jumlah baris per tabel
     */
    public static function pulihkan(string $file, ?string $koneksi = null): array
    {
        $k = self::kepala($file);
        $ada = array_map(fn ($f) => pathinfo($f, PATHINFO_FILENAME), File::glob(database_path('migrations/*.php')));
        if ($baru = array_diff($k['migrasi'], $ada)) {
            throw new InvalidArgumentException('Cadangan ini dibuat oleh versi aplikasi yang lebih baru ('.($k['versi'] ?? '?').'). Perbarui aplikasinya dulu.');
        }
        /* Susunan tabel disamakan dengan versi aplikasi ini, lalu isi lama dihapus dan diganti dalam satu transaksi. Bila gagal, isi lama tetap utuh. */
        Artisan::call('migrate', ['--force' => true, '--database' => $koneksi]);
        $db = DB::connection($koneksi);
        $skema = $db->getSchemaBuilder();
        $kolom = [];
        $hitung = [];
        $antre = [];
        $isi = 0;
        $kirim = function (string $t) use (&$antre, &$isi, $db) {
            foreach (array_chunk($antre[$t] ?? [], 200) as $c) {
                $db->table($t)->insert($c);
            }
            $antre[$t] = [];
            $isi = 0;
        };
        $sqlite = $db->getDriverName() === 'sqlite';
        try {
            $db->transaction(function () use ($file, $k, $koneksi, $skema, $db, $sqlite, &$kolom, &$hitung, &$antre, &$isi, $kirim) {
                /* hubungan antartabel baru diperiksa setelah semua baris masuk */
                $sqlite ? $db->statement('PRAGMA defer_foreign_keys = ON') : $skema->disableForeignKeyConstraints();
                foreach (self::tabel($koneksi) as $t) {
                    if (! in_array($t, self::KECUALI, true)) {
                        $db->table($t)->delete();
                    }
                }
                $gz = gzopen($file, 'rb');
                gzgets($gz, 1 << 20);
                while (($l = gzgets($gz, 64 << 20)) !== false) {
                    if (trim($l) === '') {
                        continue;
                    }
                    ['t' => $t, 'r' => $r] = json_decode($l, true, 512, JSON_THROW_ON_ERROR);
                    $kolom[$t] ??= array_flip($skema->getColumnListing($t));
                    if (! $kolom[$t]) {
                        throw new InvalidArgumentException("Tabel $t tidak ada di versi aplikasi ini.");
                    }
                    $antre[$t][] = array_intersect_key($r, $kolom[$t]);
                    $hitung[$t] = ($hitung[$t] ?? 0) + 1;
                    $isi += strlen($l);
                    if ($isi > 2 << 20 || count($antre[$t]) >= 200) {
                        foreach (array_keys($antre) as $x) {
                            $kirim($x);
                        }
                    }
                }
                gzclose($gz);
                foreach (array_keys($antre) as $x) {
                    $kirim($x);
                }
                foreach ($k['tabel'] as $t => $n) {
                    if (($hitung[$t] ?? 0) !== $n) {
                        throw new InvalidArgumentException("Cadangan tidak utuh: tabel $t berisi ".($hitung[$t] ?? 0)." dari $n baris. Tidak ada yang diubah.");
                    }
                }
            });
        } finally {
            $sqlite || $skema->enableForeignKeyConstraints();
        }

        return $hitung;
    }

    /** Cadangan otomatis di folder cadangan. Yang paling lama dihapus bila lebih dari batasnya. */
    public static function buat(string $ket = ''): string
    {
        $folder = config('rapor.cadangan');
        File::ensureDirectoryExists($folder, 0700);
        $file = $folder.DIRECTORY_SEPARATOR.'Cadangan rapor '.now()->format('Y-m-d His').($ket !== '' ? " $ket" : '').'.jsonl.gz';
        self::tulis($file);
        $semua = self::daftar();
        foreach (array_slice($semua, config('rapor.simpan_cadangan')) as $x) {
            @unlink($folder.DIRECTORY_SEPARATOR.$x['nama']);
        }

        return $file;
    }

    /** @return array<int, array{nama: string, ukuran: int, waktu: int}> terbaru dulu */
    public static function daftar(): array
    {
        $l = array_map(fn ($f) => ['nama' => basename($f), 'ukuran' => filesize($f), 'waktu' => filemtime($f)], File::glob(config('rapor.cadangan').'/*.jsonl.gz'));
        usort($l, fn ($a, $b) => strcmp($b['nama'], $a['nama']));

        return $l;
    }

    /** @return string[] */
    private static function tabel(?string $koneksi): array
    {
        $db = DB::connection($koneksi);

        /* tanpa nama database, MySQL ikut mendaftar tabel dari database lain di server yang sama */
        return array_values(array_unique($db->getSchemaBuilder()->getTableListing($db->getDriverName() === 'sqlite' ? null : $db->getDatabaseName(), false)));
    }

    /** @return array<string, string> nama kolom => jenis */
    private static function jenisKolom(string $t, ?string $koneksi): array
    {
        $j = [];
        foreach (DB::connection($koneksi)->getSchemaBuilder()->getColumns($t) as $c) {
            $j[$c['name']] = strtolower($c['type_name']);
        }

        return $j;
    }

    /** Isi disimpan sebagai teks dengan bentuk yang sama di SQLite dan MySQL. */
    private static function rapikan(array $r, array $jenis): array
    {
        foreach ($r as $k => $v) {
            if ($v === null) {
                continue;
            }
            $j = $jenis[$k] ?? '';
            $r[$k] = match (true) {
                in_array($j, ['decimal', 'numeric', 'float', 'double', 'real'], true) && is_numeric($v) => (string) (0 + $v),
                $j === 'date' => substr((string) $v, 0, 10),
                is_bool($v) => $v ? '1' : '0',
                default => (string) $v,
            };
        }
        /* urutan kolom bisa beda antara SQLite dan MySQL */
        ksort($r);

        return $r;
    }
}
