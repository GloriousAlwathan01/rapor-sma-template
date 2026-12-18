<?php

/*
 * Menjalankan aplikasi di satu komputer, tanpa Apache atau Nginx:
 *     php -S localhost:8000 -t public jalankan.php
 *
 * "php artisan serve" tidak dipakai, karena ia menyala ulang saat halaman pemasangan menulis .env.
 */
$alamat = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($alamat !== '/' && ! str_contains($alamat, '..') && ! str_ends_with($alamat, '.php') && is_file(__DIR__.'/public'.$alamat)) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/public/index.php';
require __DIR__.'/public/index.php';
