<?php

namespace App\Console\Commands;

use App\Http\Controllers\PasangController;
use App\Rapor\Cadangan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Dijalankan oleh pemasang paket Windows setiap kali memasang atau memperbarui. */
class SiapkanWindows extends Command
{
    protected $signature = 'rapor:windows';

    protected $description = 'Menyiapkan database SQLite paket Windows, lalu memperbarui susunan tabelnya';

    public function handle(): int
    {
        if (! $data = rapor_folder_data()) {
            $this->error('Perintah ini hanya untuk paket Windows.');

            return self::FAILURE;
        }
        $db = $data.DIRECTORY_SEPARATOR.'rapor.sqlite';
        is_file($db) || touch($db);
        $env = ['APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'RAPOR_PAKET' => 'windows', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $db,
            'DB_JOURNAL_MODE' => 'wal', 'DB_BUSY_TIMEOUT' => '15000', 'DB_SYNCHRONOUS' => 'normal', 'SESSION_SECURE_COOKIE' => 'false', 'LOG_CHANNEL' => 'daily'];
        PasangController::tulisEnv($env);
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => array_merge(config('database.connections.sqlite'), ['database' => $db, 'journal_mode' => 'wal', 'busy_timeout' => 15000, 'synchronous' => 'normal']), 'rapor.paket' => 'windows']);
        DB::purge('sqlite');
        if (Schema::hasTable('migrations') && DB::table('migrations')->exists()) {
            $this->line('Cadangan sebelum pembaruan: '.Cadangan::buat('sebelum pembaruan'));
        }
        Artisan::call('migrate', ['--force' => true], $this->output);
        $this->info('Database siap: '.$db);

        return self::SUCCESS;
    }
}
