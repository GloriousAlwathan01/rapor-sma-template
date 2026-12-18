<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;

class MapelPilihan extends Model
{
    use DijagaKunci;

    protected $table = 'mapel_pilihan';

    protected $guarded = [];

    public $timestamps = false;

    /** Semester 2 memakai pilihan semester 1 sampai diganti. */
    public static function lanjutkan(int $anggota): void
    {
        if (! self::where(['anggota_id' => $anggota, 'semester' => 2])->exists()) {
            self::insert(self::where(['anggota_id' => $anggota, 'semester' => 1])->pluck('mapel_id')->map(fn ($m) => ['anggota_id' => $anggota, 'mapel_id' => $m, 'semester' => 2])->all());
        }
    }

    public function sentuhanRapor(bool $hapus): array
    {
        $k = KunciRapor::ini();

        return array_map(fn ($a) => [$k->kelasAnggota($a), $this->keduanya('semester')], $this->keduanya('anggota_id'));
    }
}
