<?php

namespace App\Models;

use App\Models\Concerns\DijagaKunci;
use App\Rapor\KunciRapor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Murid extends Model
{
    use DijagaKunci;

    protected $table = 'murid';

    protected $guarded = [];

    /** Kolom identitas dan judulnya, urut seperti di format Excel. */
    public const IDENTITAS = ['nama' => 'Nama lengkap', 'nis' => 'NIS', 'nisn' => 'NISN', 'jenis_kelamin' => 'L/P', 'tempat_lahir' => 'Tempat lahir', 'tanggal_lahir' => 'Tanggal lahir', 'agama' => 'Agama', 'status_keluarga' => 'Status dalam keluarga', 'anak_ke' => 'Anak ke', 'alamat' => 'Alamat', 'telepon' => 'Telepon', 'sekolah_asal' => 'Sekolah asal', 'diterima_kelas' => 'Diterima di kelas', 'diterima_tanggal' => 'Diterima tanggal', 'ayah' => 'Nama ayah', 'ibu' => 'Nama ibu', 'pekerjaan_ayah' => 'Pekerjaan ayah', 'pekerjaan_ibu' => 'Pekerjaan ibu', 'alamat_ortu' => 'Alamat orang tua', 'telepon_ortu' => 'Telepon orang tua', 'wali' => 'Nama wali', 'alamat_wali' => 'Alamat wali', 'telepon_wali' => 'Telepon wali', 'pekerjaan_wali' => 'Pekerjaan wali'];

    public const TANGGAL = ['tanggal_lahir', 'diterima_tanggal'];

    public static function panjang(string $kolom): int
    {
        return ['nama' => 255, 'nis' => 30, 'nisn' => 20, 'tempat_lahir' => 255, 'agama' => 20][$kolom] ?? 300;
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(AnggotaKelas::class, 'murid_id');
    }

    /** Punya nilai, kehadiran, atau catatan, jadi tidak boleh dihapus. */
    public function punyaRiwayat(): bool
    {
        return $this->anggota()->where(fn ($q) => $q->whereHas('nilai')->orWhereHas('nilaiUjian')->orWhereHas('rapor', fn ($q) => $q->whereNotNull('sakit')->orWhereNotNull('izin')->orWhereNotNull('alpa')->orWhere('catatan', '!=', '')))->exists();
    }

    protected function childRouteBindingRelationshipName($childType)
    {
        return $childType;
    }

    /** Identitas boleh diperbaiki karena rapor yang dikunci memakai salinannya. Menghapus murid ikut menghapus nilainya. */
    public function sentuhanRapor(bool $hapus): array
    {
        return $hapus ? $this->anggota()->get()->map(fn ($a) => [$a->kelas_id, KunciRapor::rentang($a->dari_semester, $a->sampai_semester)])->all() : [];
    }
}
