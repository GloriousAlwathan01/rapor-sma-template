<?php

namespace App\Rapor;

use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\StatusRapor;

/**
 * Penjaga terakhir rapor yang sudah dikunci. Setiap model yang isinya muncul di rapor memanggil periksa() sebelum disimpan atau dihapus,
 * termasuk lewat ubah dan hapus massal, jadi tidak ada jalur yang lolos walau hak aksesnya keliru.
 */
final class KunciRapor
{
    /** @var array<string, true>|null kelas_id|semester */
    private ?array $dikunci = null;

    private array $kelasAnggota = [];

    private array $kelasMapel = [];

    private int $lewat = 0;

    public static function ini(): self
    {
        return app(self::class);
    }

    /** Hanya untuk pemindahan data dari versi demo, yang memang memasukkan rapor yang sudah dikunci. */
    public function lewati(callable $f): mixed
    {
        $this->lewat++;
        try {
            return $f();
        } finally {
            $this->lewat--;
            $this->segarkan();
        }
    }

    public function dilewati(): bool
    {
        return $this->lewat > 0;
    }

    public function segarkan(): void
    {
        $this->dikunci = null;
    }

    public function terkunci(int $kelas, int $semester): bool
    {
        $this->dikunci ??= StatusRapor::where('status', 'dikunci')->get(['kelas_id', 'semester'])->mapWithKeys(fn ($s) => ["$s->kelas_id|$s->semester" => true])->all();

        return isset($this->dikunci["$kelas|$semester"]);
    }

    /** @param int|int[]|null $semester */
    public function periksa(?int $kelas, int|array|null $semester): void
    {
        if ($this->lewat || ! $kelas) {
            return;
        }
        foreach ((array) $semester as $s) {
            if ($this->terkunci($kelas, (int) $s)) {
                $nama = Kelas::whereKey($kelas)->value('nama');
                throw new RaporDikunci("Rapor kelas $nama semester $s sudah dikunci. Minta admin membuka kuncinya dulu.");
            }
        }
    }

    public function kelasAnggota(?int $anggota): ?int
    {
        return $anggota ? $this->kelasAnggota[$anggota] ??= AnggotaKelas::whereKey($anggota)->value('kelas_id') : null;
    }

    public function kelasMapel(?int $mapel): ?int
    {
        return $mapel ? $this->kelasMapel[$mapel] ??= Mapel::whereKey($mapel)->value('kelas_id') : null;
    }

    /** @return int[] */
    public static function rentang(?int $dari, ?int $sampai): array
    {
        return $dari && $sampai && $dari <= $sampai ? range($dari, $sampai) : [];
    }
}
