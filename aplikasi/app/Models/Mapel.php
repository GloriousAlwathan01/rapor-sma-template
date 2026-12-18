<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mapel extends Model
{
    use DijagaKunci;

    protected $table = 'mapel';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['agama' => 'boolean'];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'guru_id');
    }

    public function tujuan(): HasMany
    {
        return $this->hasMany(TujuanPembelajaran::class, 'mapel_id')->orderBy('urutan');
    }

    /** Pengajar dan urutan boleh diganti. Nama, kelompok, dan kurikulum ikut tercetak. */
    public function sentuhanRapor(bool $hapus): array
    {
        return $hapus || ($this->exists && $this->isDirty(['nama', 'kelompok', 'agama', 'kurikulum', 'kelas_id'])) ? array_map(fn ($k) => [$k, [1, 2]], $this->keduanya('kelas_id')) : [];
    }
}
