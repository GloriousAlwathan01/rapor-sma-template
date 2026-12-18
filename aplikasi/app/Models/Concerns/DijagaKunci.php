<?php

namespace App\Models\Concerns;

use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Builder;

/**
 * Model yang isinya ikut tercetak di rapor. Penyimpanan dan penghapusan ditolak bila menyentuh semester yang sudah dikunci.
 * Model memberi tahu pasangan kelas dan semester yang tersentuh lewat sentuhanRapor().
 */
trait DijagaKunci
{
    /** @return array<int, array{0: ?int, 1: int|int[]|null}> */
    abstract public function sentuhanRapor(bool $hapus): array;

    public static function bootDijagaKunci(): void
    {
        static::saving(fn ($m) => $m->jagaKunci(false));
        static::deleting(fn ($m) => $m->jagaKunci(true));
    }

    public function jagaKunci(bool $hapus): void
    {
        $k = KunciRapor::ini();
        if (! $k->dilewati()) {
            foreach ($this->sentuhanRapor($hapus) as [$kelas, $semester]) {
                $k->periksa($kelas, $semester);
            }
        }
    }

    /** Nilai sebuah kolom sekarang dan sebelum diubah, tanpa yang kosong. */
    protected function keduanya(string $kolom): array
    {
        return array_values(array_unique(array_filter([$this->getAttribute($kolom), $this->getOriginal($kolom)], fn ($x) => $x !== null)));
    }

    public function newEloquentBuilder($query): Builder
    {
        return new BuilderDijaga($query);
    }

    protected function performUpdate(Builder $query)
    {
        return parent::performUpdate($query instanceof BuilderDijaga ? $query->tanpaPeriksa() : $query);
    }

    protected function performDeleteOnModel()
    {
        $q = $this->setKeysForSaveQuery($this->newModelQuery());
        ($q instanceof BuilderDijaga ? $q->tanpaPeriksa() : $q)->delete();
        $this->exists = false;
    }
}
