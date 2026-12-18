<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;

class NilaiTp extends Model
{
    use DijagaKunci;

    protected $table = 'nilai_tp';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['angka' => 'float'];
    }

    public function sentuhanRapor(bool $hapus): array
    {
        return Nilai::whereIn('id', $this->keduanya('nilai_id'))->get(['anggota_id', 'semester'])->map(fn ($n) => [KunciRapor::ini()->kelasAnggota($n->anggota_id), $n->semester])->all();
    }
}
