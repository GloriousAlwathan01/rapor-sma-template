<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\Pengguna;

class KelasPolicy
{
    /** Membuka halaman kelas. Guru mapel hanya melihat mapelnya sendiri di dalamnya. */
    public function lihat(Pengguna $p, Kelas $k): bool
    {
        return $this->lihatSemua($p, $k) || $k->mapel()->where('guru_id', $p->id)->exists();
    }

    /** Melihat seluruh nilai, kehadiran, dan catatan murid di kelas. */
    public function lihatSemua(Pengguna $p, Kelas $k): bool
    {
        return $p->melihatSemua() || $k->wali_id === $p->id;
    }

    /** Menentukan mapel pilihan tiap murid. */
    public function aturPilihan(Pengguna $p, Kelas $k, int $semester): bool
    {
        return ($p->admin || $k->wali_id === $p->id) && $k->statusSemester($semester) === 'draf';
    }

    /** Mengunduh rapor, pelengkap, dan leger. */
    public function cetak(Pengguna $p, Kelas $k): bool
    {
        return $this->lihatSemua($p, $k);
    }

    public function ajukan(Pengguna $p, Kelas $k, int $semester): bool
    {
        return $k->wali_id === $p->id && $k->statusSemester($semester) === 'draf';
    }

    public function batalAjukan(Pengguna $p, Kelas $k, int $semester): bool
    {
        return $k->wali_id === $p->id && $k->statusSemester($semester) === 'diajukan';
    }

    /** Mengunci atau mengembalikan rapor yang diajukan. */
    public function periksa(Pengguna $p, Kelas $k, int $semester): bool
    {
        return $p->admin && $k->statusSemester($semester) === 'diajukan';
    }

    public function bukaKunci(Pengguna $p, Kelas $k, int $semester): bool
    {
        return $p->admin && $k->statusSemester($semester) === 'dikunci';
    }

    /** Mengisi kehadiran, ujian sekolah, dan catatan. */
    public function isiRapor(Pengguna $p, Kelas $k, int $semester): bool
    {
        return $k->wali_id === $p->id && $k->statusSemester($semester) === 'draf';
    }
}
