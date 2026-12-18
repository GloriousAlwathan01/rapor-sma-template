<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusRapor extends Model
{
    use DijagaKunci;

    protected $table = 'status_rapor';

    protected $guarded = [];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    /** Selama dikunci, hanya statusnya yang boleh berubah, yaitu saat kunci dibuka. */
    public function sentuhanRapor(bool $hapus): array
    {
        if (! $hapus && (! $this->exists || $this->isDirty('status') || ! $this->isDirty())) {
            return [];
        }

        return [[$this->getOriginal('kelas_id'), $this->getOriginal('semester')]];
    }

    protected static function booted(): void
    {
        static::saved(fn () => KunciRapor::ini()->segarkan());
        static::deleted(fn () => KunciRapor::ini()->segarkan());
    }

    public function cetakan(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CetakanRapor::class, 'status_id');
    }

    public function diajukanOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diajukan_oleh');
    }

    public function dikunciOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dikunci_oleh');
    }

    protected function casts(): array
    {
        return ['diajukan_pada' => 'datetime', 'dikunci_pada' => 'datetime'];
    }
}
