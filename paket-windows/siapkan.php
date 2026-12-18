<?php

/*
 * Dijalankan pemasang dengan "php.exe -n" (tanpa php.ini, karena php.ini justru dibuat di sini).
 * Menulis php.ini dan httpd.conf dengan lokasi pemasangan, memilih port, dan membuat pintasan ke aplikasi.
 */
$akar = rtrim(str_replace('\\', '/', $argv[1] ?? dirname(__DIR__)), '/');
$data = "$akar/data";
is_dir($data) || mkdir($data, 0700, true);

/* port 80 bila kosong, supaya alamatnya cukup http://192.168.x.x; port yang sudah dipakai sebelumnya dipertahankan */
$port = is_file("$data/port.txt") ? (int) trim(file_get_contents("$data/port.txt")) : 0;
if ($port < 1) {
    foreach ([80, 8080, 8000, 8081, 8888] as $p) {
        $s = @stream_socket_server("tcp://0.0.0.0:$p");
        if ($s) {
            fclose($s);
            $port = $p;
            break;
        }
    }
    $port = $port ?: 8080;
    file_put_contents("$data/port.txt", "$port\n");
}

$ganti = fn (string $templat) => strtr(file_get_contents(__DIR__."/$templat"), ['@AKAR@' => $akar, '@PORT@' => (string) $port, '@MUAT@' => implode("\n", array_map(
    fn ($f) => 'LoadFile "'.$akar.'/php/'.basename($f).'"',
    /* php8ts.dll dulu, lalu pustaka yang dipakai ekstensi */
    (function ($l) { usort($l, fn ($a, $b) => (int) ! preg_match('/^php\d+ts/i', basename($a)) <=> (int) ! preg_match('/^php\d+ts/i', basename($b)) ?: strcmp($a, $b)); return $l; })(array_filter(glob("$akar/php/*.dll") ?: [], fn ($f) => preg_match('/^(php\d+ts|lib[a-z0-9_-]+|nghttp2|icu[a-z]+\d+)\.dll$/i', basename($f))))
))]);
file_put_contents("$akar/php/php.ini", $ganti('php.ini.templat'));
file_put_contents("$akar/apache/conf/httpd.conf", $ganti('httpd.conf.templat'));
file_put_contents("$akar/Buka Rapor SMA.url", "[InternetShortcut]\r\nURL=http://localhost".($port === 80 ? '' : ":$port")."/\r\nIconFile=".str_replace('/', '\\', "$akar/paket/ikon.ico")."\r\nIconIndex=0\r\n");
echo "Port $port\n";
