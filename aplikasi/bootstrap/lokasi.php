<?php

/*
 * Paket Windows menyimpan .env, database, cadangan, dan storage di folder "data" di samping folder aplikasi,
 * sehingga pembaruan versi cukup mengganti folder aplikasi. Penandanya file paket-windows.txt yang hanya ada di paket itu.
 */
if (! function_exists('rapor_folder_data')) {
    function rapor_folder_data(): ?string
    {
        static $d = false;
        if ($d === false) {
            $d = is_file(dirname(__DIR__).'/paket-windows.txt') ? dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'data' : null;
        }

        return $d;
    }
}
