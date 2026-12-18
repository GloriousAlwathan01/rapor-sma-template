<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use App\Rapor\Catat;
use App\Rapor\Sandi;
use Illuminate\Console\Command;

class AturSandi extends Command
{
    protected $signature = 'rapor:sandi {nama_pengguna}';

    protected $description = 'Membuat kata sandi awal baru untuk satu akun';

    public function handle(): int
    {
        $p = Pengguna::where('nama_pengguna', $this->argument('nama_pengguna'))->first();
        if (! $p) {
            $this->error('Nama pengguna tidak ditemukan.');

            return self::FAILURE;
        }
        $sandi = Sandi::acak();
        $p->forceFill(['kata_sandi' => $sandi, 'wajib_ganti_sandi' => true])->save();
        Catat::tulis("Mengatur ulang kata sandi $p->nama lewat server", $p);
        $this->info("Kata sandi awal untuk $p->nama: $sandi");

        return self::SUCCESS;
    }
}
