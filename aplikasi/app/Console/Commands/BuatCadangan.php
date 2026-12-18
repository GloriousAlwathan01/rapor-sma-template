<?php

namespace App\Console\Commands;

use App\Rapor\Cadangan;
use Illuminate\Console\Command;

class BuatCadangan extends Command
{
    protected $signature = 'rapor:cadangan {berkas? : Simpan ke berkas ini, bukan ke folder cadangan} {--ket= : Keterangan di nama berkas}';

    protected $description = 'Mencadangkan seluruh isi database ke satu berkas .jsonl.gz';

    public function handle(): int
    {
        $f = $this->argument('berkas');
        $f ? Cadangan::tulis($f) : $f = Cadangan::buat((string) $this->option('ket'));
        $this->info("Cadangan tersimpan: $f");

        return self::SUCCESS;
    }
}
