<?php

namespace App\Models\Concerns;

use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Builder;

/** Ubah dan hapus massal tidak memicu event model, jadi barisnya diperiksa satu per satu lebih dulu. */
class BuilderDijaga extends Builder
{
    private bool $periksa = true;

    /** Dipakai model yang sudah memeriksa dirinya sendiri lewat event. */
    public function tanpaPeriksa(): static
    {
        $this->periksa = false;

        return $this;
    }

    public function update(array $values)
    {
        if ($this->periksa && ! KunciRapor::ini()->dilewati()) {
            foreach ($this->clone()->get() as $m) {
                $m->forceFill(array_filter($values, fn ($v) => ! is_object($v)))->jagaKunci(false);
            }
        }
        $n = parent::update($values);
        KunciRapor::ini()->segarkan();

        return $n;
    }

    public function delete()
    {
        if ($this->periksa && ! KunciRapor::ini()->dilewati()) {
            foreach ($this->clone()->get() as $m) {
                $m->jagaKunci(true);
            }
        }
        $n = parent::delete();
        KunciRapor::ini()->segarkan();

        return $n;
    }
}
