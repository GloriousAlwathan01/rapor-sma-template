<?php

namespace App\Console\Commands;

use App\Rapor\PindahData;
use Illuminate\Console\Command;
use InvalidArgumentException;

class PindahCadangan extends Command
{
    protected $signature = 'rapor:pindah {file : File cadangan .json dari versi demo}';

    protected $description = 'Memindahkan data dari versi demo ke server';

    public function handle(PindahData $pindah): int
    {
        $isi = is_file($this->argument('file')) ? json_decode(file_get_contents($this->argument('file')), true) : null;
        try {
            $h = $pindah->jalankan(is_array($isi) ? $isi : []);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info(collect($h['jumlah'])->map(fn ($n, $k) => "$n $k")->implode(', ').' dipindahkan.');
        $this->warn('Kata sandi awal hanya tampil sekali. Bagikan langsung ke tiap guru.');
        $this->table(['Nama', 'Nama pengguna', 'Kata sandi awal'], $h['akun']);

        return self::SUCCESS;
    }
}
