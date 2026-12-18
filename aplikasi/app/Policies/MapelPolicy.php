<?php

namespace App\Policies;

use App\Models\KirimanNilai;
use App\Models\Mapel;
use App\Models\Pengguna;
use App\Models\Sekolah;

class MapelPolicy
{
    public function lihat(Pengguna $p, Mapel $m): bool
    {
        return $m->guru_id === $p->id || $p->can('lihatSemua', $m->kelas);
    }

    /** Guru pengajar, atau wali kelas bila sekolah mengizinkan. */
    private function pengisi(Pengguna $p, Mapel $m): bool
    {
        return $m->guru_id === $p->id || ($m->kelas->wali_id === $p->id && (Sekolah::first()?->aturanNilai()->lain['wali_isi'] ?? false));
    }

    /** Mengisi nilai, selama belum dikirim dan rapor masih draf. */
    public function isi(Pengguna $p, Mapel $m, int $semester): bool
    {
        return $this->pengisi($p, $m) && $m->kelas->statusSemester($semester) === 'draf' && ! $this->dikirim($m, $semester);
    }

    /** Membuka lagi nilai yang sudah dikirim: pengisinya, wali kelas, atau admin. */
    public function bukaKiriman(Pengguna $p, Mapel $m, int $semester): bool
    {
        return ($p->admin || $m->kelas->wali_id === $p->id || $this->pengisi($p, $m)) && $m->kelas->statusSemester($semester) === 'draf' && $this->dikirim($m, $semester);
    }

    private function dikirim(Mapel $m, int $semester): bool
    {
        return KirimanNilai::where(['mapel_id' => $m->id, 'semester' => $semester])->exists();
    }

    /** Mengubah tujuan pembelajaran: admin atau yang mengisi nilainya. */
    public function ubahTp(Pengguna $p, Mapel $m, int $semester): bool
    {
        return $p->admin
            ? $m->kelas->statusSemester($semester) === 'draf' && ! $this->dikirim($m, $semester)
            : $this->isi($p, $m, $semester);
    }
}
