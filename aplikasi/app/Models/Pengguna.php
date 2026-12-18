<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';

    protected $attributes = ['admin' => false, 'pemantau' => false, 'aktif' => true];

    /* peran dan status hanya boleh diisi satu per satu di kode, tidak lewat isian formulir */
    protected $guarded = ['admin', 'pemantau', 'aktif'];

    protected $hidden = ['kata_sandi', 'remember_token'];

    protected $authPasswordName = 'kata_sandi';

    protected function casts(): array
    {
        return ['kata_sandi' => 'hashed', 'admin' => 'boolean', 'pemantau' => 'boolean', 'aktif' => 'boolean', 'wajib_ganti_sandi' => 'boolean', 'terakhir_masuk' => 'datetime'];
    }

    /** "Siti Rahmawati, S.Pd." menjadi siti.rahmawati, ditambah angka bila sudah dipakai. */
    public static function namaBaru(string $nama): string
    {
        $kata = collect(preg_split('/\s+/', Str::before($nama, ',')))->reject(fn ($x) => str_ends_with($x, '.'))->map(fn ($x) => preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($x))))->filter()->take(2);
        $dasar = $n = str_pad($kata->implode('.') ?: 'guru', 3, '0');
        for ($i = 2; self::where('nama_pengguna', $n)->exists(); $i++) {
            $n = $dasar.$i;
        }

        return $n;
    }

    public function melihatSemua(): bool
    {
        return $this->admin || $this->pemantau;
    }

    /** Kelas yang boleh dibuka: semua untuk admin dan kepala sekolah, selain itu hanya yang diwalikan atau diajar. */
    public function kelasTerlihat(): Builder
    {
        return Kelas::query()->when(! $this->melihatSemua(), fn ($q) => $q->where(fn ($q) => $q
            ->where('wali_id', $this->id)
            ->orWhereHas('semuaMapel', fn ($q) => $q->where('guru_id', $this->id))));
    }

    public function peran(): string
    {
        $p = array_filter([
            $this->admin ? 'Admin' : null,
            $this->pemantau ? 'Kepala sekolah' : null,
            Kelas::where('wali_id', $this->id)->exists() ? 'Wali kelas' : null,
            Mapel::where('guru_id', $this->id)->exists() ? 'Guru mapel' : null,
        ]);

        return $p ? implode(', ', $p) : 'Belum ada tugas';
    }
}
