<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Kelas extends Model
{
    use DijagaKunci;

    protected $table = 'kelas';

    protected $guarded = [];

    public function wali(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'wali_id');
    }

    public function status(): HasMany
    {
        return $this->hasMany(StatusRapor::class, 'kelas_id');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(AnggotaKelas::class, 'kelas_id');
    }

    public function semuaMapel(): HasMany
    {
        return $this->hasMany(Mapel::class, 'kelas_id')->orderBy('urutan');
    }

    /** X-2 sebelum X-10. */
    public static function urut(Collection $kelas): Collection
    {
        return $kelas->sort(fn ($a, $b) => $a->tingkat <=> $b->tingkat ?: strnatcasecmp($a->nama, $b->nama))->values();
    }

    /** Murid yang terdaftar di kelas ini pada semester tertentu. */
    public function anggotaPada(int $semester): HasMany
    {
        return $this->anggota()->pada($semester);
    }

    /** Boleh diubah susunannya selama rapor belum diajukan. */
    public function draf(int ...$semester): bool
    {
        return collect($semester ?: [1, 2])->every(fn ($s) => $this->statusSemester($s) === 'draf');
    }

    /** Mapel sesuai kurikulum yang sedang dipakai kelas ini. */
    public function mapel(): HasMany
    {
        return $this->semuaMapel()->where('kurikulum', $this->kunciKurikulum());
    }

    public function statusSemester(int $semester): string
    {
        return $this->status->firstWhere('semester', $semester)?->status ?? 'draf';
    }

    public function kunciKurikulum(): string
    {
        return $this->kurikulum === 'k13' ? "k13-$this->jurusan" : $this->kurikulum;
    }

    /** Alamat /kelas/1/mapel/2 hanya sah bila mapel 2 memang milik kelas 1. Nama relasi bahasa Indonesia tidak dijamakkan. */
    protected function childRouteBindingRelationshipName($childType)
    {
        return $childType;
    }

    public function sentuhanRapor(bool $hapus): array
    {
        return $hapus || ($this->exists && $this->isDirty(['kurikulum', 'jurusan'])) ? [[$this->id, [1, 2]]] : [];
    }
}
