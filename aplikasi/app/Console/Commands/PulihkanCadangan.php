<?php

namespace App\Console\Commands;

use App\Rapor\Cadangan;
use Illuminate\Console\Command;
use InvalidArgumentException;

class PulihkanCadangan extends Command
{
    protected $signature = 'rapor:pulihkan {berkas : Berkas .jsonl.gz dari rapor:cadangan atau menu Cadangan} {--paksa : Tanpa pertanyaan}';

    protected $description = 'Mengganti seluruh isi database dengan isi cadangan';

    public function handle(): int
    {
        $f = $this->argument('berkas');
        try {
            $k = Cadangan::kepala($f);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->line("Cadangan dari {$k['dibuat']}, versi {$k['versi']}, ".array_sum($k['tabel']).' baris.');
        if (! $this->option('paksa') && ! $this->confirm('Seluruh isi database sekarang akan diganti. Lanjutkan?')) {
            return self::FAILURE;
        }
        try {
            $sebelum = Cadangan::buat('sebelum dipulihkan');
            $this->line("Isi sebelumnya dicadangkan ke $sebelum");
            $n = Cadangan::pulihkan($f);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('Selesai: '.array_sum($n).' baris dipulihkan.');

        return self::SUCCESS;
    }
}
