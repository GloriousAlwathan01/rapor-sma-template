<?php

namespace App\Models;

use App\Rapor\Hitung;
use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nilai extends Model
{
    use DijagaKunci;

    protected $table = 'nilai';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['akhir' => 'float', 'keterampilan' => 'float', 'ph1' => 'float', 'ph2' => 'float', 'ph3' => 'float', 'pts' => 'float', 'pas' => 'float', 'praktik' => 'float', 'produk' => 'float', 'proyek' => 'float', 'tanda_tp' => 'array'];
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class, 'mapel_id');
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaKelas::class, 'anggota_id');
    }

    public function tp(): HasMany
    {
        return $this->hasMany(NilaiTp::class, 'nilai_id');
    }

    /**
     * Menghitung nilai dari rinciannya. Null berarti tidak ada rincian, jadi nilai yang diketik guru dipertahankan.
     *
     * @param  ?array  $tpBerlaku  id TP yang dipakai murid ini, bila TP-nya dibedakan per agama
     * @return array{akhir: ?int, keterampilan: ?int}
     */
    public function hitung(Hitung $h, bool $kurtilas, array $ujian, ?array $absen, ?array $tpBerlaku = null): array
    {
        return $kurtilas
            ? ['akhir' => $h->pengetahuan([$this->ph1, $this->ph2, $this->ph3], $this->pts, $this->pas, $ujian, $absen), 'keterampilan' => $h->keterampilan([$this->praktik, $this->produk, $this->proyek])]
            : ['akhir' => $h->nilaiAkhir($this->tp->when($tpBerlaku !== null, fn ($t) => $t->whereIn('tujuan_pembelajaran_id', $tpBerlaku))->pluck('angka')->all(), $this->pts, $this->pas, $ujian, $absen), 'keterampilan' => null];
    }

    public function sentuhanRapor(bool $hapus): array
    {
        $k = KunciRapor::ini();

        return array_map(fn ($a) => [$k->kelasAnggota($a), $this->keduanya('semester')], $this->keduanya('anggota_id'));
    }
}
