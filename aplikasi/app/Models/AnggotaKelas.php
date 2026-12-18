<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnggotaKelas extends Model
{
    use DijagaKunci;

    protected $table = 'anggota_kelas';

    protected $guarded = [];

    public $timestamps = false;

    public function scopePada(Builder $q, int $semester): void
    {
        $q->where('dari_semester', '<=', $semester)->where('sampai_semester', '>=', $semester);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'anggota_id');
    }

    public function rapor(): HasMany
    {
        return $this->hasMany(Rapor::class, 'anggota_id');
    }

    public function nilaiUjian(): HasMany
    {
        return $this->hasMany(NilaiUjian::class, 'anggota_id');
    }

    /** Semester yang bertambah atau berkurang dari keanggotaan ini. */
    public function sentuhanRapor(bool $hapus): array
    {
        $kini = KunciRapor::rentang($this->dari_semester ?? 1, $this->sampai_semester ?? 2);
        if ($hapus || ! $this->exists) {
            return [[$this->getOriginal('kelas_id') ?? $this->kelas_id, $hapus ? KunciRapor::rentang($this->getOriginal('dari_semester'), $this->getOriginal('sampai_semester')) : $kini]];
        }
        $lama = KunciRapor::rentang($this->getOriginal('dari_semester'), $this->getOriginal('sampai_semester'));
        if ($this->isDirty('kelas_id') || $this->isDirty('murid_id')) {
            return [[$this->getOriginal('kelas_id'), $lama], [$this->kelas_id, $kini]];
        }

        return [[$this->kelas_id, array_values(array_merge(array_diff($kini, $lama), array_diff($lama, $kini)))]];
    }
}
