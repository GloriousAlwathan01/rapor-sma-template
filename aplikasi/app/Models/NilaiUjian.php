<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiUjian extends Model
{
    use DijagaKunci;

    protected $table = 'nilai_ujian';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['angka' => 'float'];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function sentuhanRapor(bool $hapus): array
    {
        $k = KunciRapor::ini();

        return array_map(fn ($a) => [$k->kelasAnggota($a), $this->keduanya('semester')], $this->keduanya('anggota_id'));
    }
}
