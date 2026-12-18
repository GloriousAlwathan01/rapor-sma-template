<?php

require_once __DIR__.'/lokasi.php';

/* Pertama kali dibuka: buat .env dengan kunci acak dan kode pemasangan, supaya tidak perlu terminal. */
(function (string $akar): void {
    if (getenv('APP_ENV') === 'testing' || ($_SERVER['APP_ENV'] ?? '') === 'testing') {
        return;
    }
    $data = rapor_folder_data();
    $folder = $data ?? $akar;
    if ($data !== null) {
        foreach (['storage/app/cadangan', 'storage/framework/cache', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $x) {
            is_dir("$data/$x") || @mkdir("$data/$x", 0700, true);
        }
    }
    if (! is_file("$folder/.env") && is_writable($folder)) {
        $isi = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), file_get_contents("$akar/.env.example"));
        file_put_contents("$folder/.env", $isi, LOCK_EX);
        @chmod("$folder/.env", 0600);
    }
    $simpan = ($data !== null ? "$data/storage" : "$akar/storage").'/app';
    $kode = "$simpan/kode-pasang.txt";
    if (! is_file("$simpan/terpasang") && ! is_file($kode) && is_writable($simpan)) {
        file_put_contents($kode, implode('-', str_split(bin2hex(random_bytes(8)), 4))."\n", LOCK_EX);
        @chmod($kode, 0600);
    }
})(dirname(__DIR__));
