<?php

namespace App\Console\Commands;

use App\Rapor\PindahData;
use Illuminate\Console\Command;
use InvalidArgumentException;

class IsiContoh extends Command
{
    protected $signature = 'rapor:contoh {--ulang : Kosongkan database lalu isi lagi} {--sandi= : Kata sandi untuk semua akun contoh}';

    protected $description = 'Mengisi data contoh: 1 sekolah, 16 guru, 7 kelas, dan 80 murid rekaan';

    public function handle(PindahData $pindah): int
    {
        if ($this->option('ulang')) {
            if (! $this->input->isInteractive() && ! app()->environment('local', 'testing')) {
                $this->error('Pengosongan database harus dikonfirmasi langsung.');

                return self::FAILURE;
            }
            if (! app()->environment('testing') && ! $this->confirm('Semua isi database akan dihapus permanen. Lanjutkan?', app()->environment('local'))) {
                return self::FAILURE;
            }
            $this->callSilently('migrate:fresh', ['--force' => true]);
        }
        try {
            $h = $pindah->jalankan(json_decode(file_get_contents(database_path('data/contoh.json')), true), $this->option('sandi'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $s = \App\Models\Sekolah::first();
        $s->update(['aturan' => array_replace_recursive($s->aturan, ['lain' => ['contoh' => true]])]);
        $this->info(collect($h['jumlah'])->map(fn ($n, $k) => "$n $k")->implode(', ').' ditambahkan.');
        $this->table(['Nama', 'Nama pengguna', 'Kata sandi awal'], $h['akun']);

        return self::SUCCESS;
    }
}
