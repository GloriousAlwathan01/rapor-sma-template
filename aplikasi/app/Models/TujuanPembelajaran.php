<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;

class TujuanPembelajaran extends Model
{
    use DijagaKunci;

    protected $table = 'tujuan_pembelajaran';

    protected $guarded = [];

    public $timestamps = false;

    public function sentuhanRapor(bool $hapus): array
    {
        $k = KunciRapor::ini();

        return array_map(fn ($m) => [$k->kelasMapel($m), $this->keduanya('semester')], $this->keduanya('mapel_id'));
    }
}
