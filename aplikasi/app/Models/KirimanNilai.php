<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;

class KirimanNilai extends Model
{
    use DijagaKunci;

    protected $table = 'kiriman_nilai';

    protected $guarded = [];

    public $timestamps = false;

    public function mapel(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Mapel::class, 'mapel_id');
    }

    protected function casts(): array
    {
        return ['dikirim_pada' => 'datetime'];
    }

    public function sentuhanRapor(bool $hapus): array
    {
        $k = KunciRapor::ini();

        return array_map(fn ($m) => [$k->kelasMapel($m), $this->keduanya('semester')], $this->keduanya('mapel_id'));
    }
}
