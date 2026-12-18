<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;

class Rapor extends Model
{
    use DijagaKunci;

    protected $table = 'rapor';

    protected $guarded = [];

    public function anggota(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(AnggotaKelas::class, 'anggota_id');
    }

    protected function casts(): array
    {
        return ['kokurikuler' => 'array', 'sikap' => 'array', 'ekstrakurikuler' => 'array', 'prestasi' => 'array'];
    }

    public function sentuhanRapor(bool $hapus): array
    {
        $k = KunciRapor::ini();

        return array_map(fn ($a) => [$k->kelasAnggota($a), $this->keduanya('semester')], $this->keduanya('anggota_id'));
    }
}
