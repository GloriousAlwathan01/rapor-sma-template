<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Rapor\Aturan;
use Dotenv\Dotenv;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use PDO;
use PDOException;
use RuntimeException;

class PasangController extends Controller
{
    public function form(): View
    {
        return view('pasang', ['syarat' => $this->syarat(), 'windows' => self::windows(), 'tanpaKode' => self::tanpaKode(request())]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $windows = self::windows();
        $v = $request->validate(($windows ? [] : [
            'db_host' => ['required', 'regex:/^[A-Za-z0-9._\-]+$/'], 'db_port' => ['required', 'integer', 'between:1,65535'],
            'db_nama' => ['required', 'regex:/^[A-Za-z0-9_\-]+$/'], 'db_pengguna' => ['required', 'string', 'max:100'], 'db_sandi' => ['nullable', 'string', 'max:200']]) + (self::tanpaKode($request) ? [] : ['kode' => ['required', 'string']]) + [
            'sekolah' => ['required', 'string', 'max:200'], 'kurikulum' => ['required', 'in:merdeka,k13'],
            'nama' => ['required', 'string', 'max:200'], 'nama_pengguna' => ['required', 'regex:/^[a-z0-9._\-]{3,60}$/'], 'sandi' => ['required', 'confirmed', Password::min(10)],
        ], [
            'required' => 'Bagian ini wajib diisi.', 'db_host.regex' => 'Alamat server database tidak valid.', 'db_nama.regex' => 'Nama database hanya boleh berisi huruf, angka, garis bawah, dan tanda hubung.',
            'db_port.*' => 'Port berupa angka, biasanya 3306.', 'nama_pengguna.regex' => 'Pakai 3 sampai 60 huruf kecil, angka, titik, atau tanda hubung, tanpa spasi.',
            'sandi.confirmed' => 'Kedua kata sandi belum sama.', 'sandi.min' => 'Kata sandi minimal 10 karakter.',
        ]);
        $kode = is_file(config('rapor.kode_pasang')) ? trim(file_get_contents(config('rapor.kode_pasang'))) : '';
        if (! self::tanpaKode($request) && ($kode === '' || ! hash_equals($kode, trim($v['kode'])))) {
            throw ValidationException::withMessages(['kode' => 'Kode pemasangan belum cocok. Salin dari file storage/app/kode-pasang.txt di server.']);
        }
        if (in_array(false, array_column($this->syarat(), 'lolos'), true)) {
            throw ValidationException::withMessages(['kode' => 'Server belum memenuhi syarat. Lihat daftar di atas.']);
        }
        if (! $windows) {
            $db = ['host' => $v['db_host'], 'port' => (int) $v['db_port'], 'database' => $v['db_nama'], 'username' => $v['db_pengguna'], 'password' => $v['db_sandi'] ?? ''];
            $this->cobaDatabase($db);
            config(['database.default' => 'mysql', 'database.connections.mysql' => array_merge(config('database.connections.mysql'), $db)]);
            DB::purge('mysql');
        }
        if (Schema::hasTable('sekolah') && Sekolah::exists()) {
            throw ValidationException::withMessages([$windows ? 'sekolah' : 'db_nama' => 'Database ini sudah berisi data sekolah. Pakai database yang masih kosong.']);
        }
        Artisan::call('migrate', ['--force' => true]);
        DB::transaction(function () use ($v) {
            Sekolah::create(['nama' => $v['sekolah'], 'kurikulum' => $v['kurikulum'], 'kementerian' => 'Kementerian Pendidikan Dasar dan Menengah', 'aturan' => Aturan::bawaan()]);
            $p = new Pengguna(['nama' => $v['nama'], 'nama_pengguna' => $v['nama_pengguna'], 'kata_sandi' => $v['sandi'], 'wajib_ganti_sandi' => false]);
            $p->admin = true;
            $p->save();
        });
        self::tulisEnv(['APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_URL' => $request->getSchemeAndHttpHost(), 'SESSION_SECURE_COOKIE' => $request->isSecure() ? 'true' : 'false']
            + ($windows ? [] : ['DB_CONNECTION' => 'mysql', 'DB_HOST' => $db['host'], 'DB_PORT' => (string) $db['port'], 'DB_DATABASE' => $db['database'], 'DB_USERNAME' => $db['username'], 'DB_PASSWORD' => $db['password']]));
        file_put_contents(config('rapor.penanda'), now()->toIso8601String()."\n");
        @unlink(config('rapor.kode_pasang'));

        return redirect('/masuk')->with('baru', true);
    }

    public static function windows(): bool
    {
        return config('rapor.paket') === 'windows';
    }

    /** Di paket Windows, yang membuka dari komputer server itu sendiri sudah pasti pemiliknya. */
    public static function tanpaKode(Request $request): bool
    {
        return self::windows() && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);
    }

    /** @return array<int, array{nama: string, lolos: bool, saran: string}> */
    private function syarat(): array
    {
        $s = [['nama' => 'PHP 8.3 atau lebih baru (sekarang '.PHP_VERSION.')', 'lolos' => PHP_VERSION_ID >= 80300, 'saran' => 'Ganti versi PHP di panel hosting.']];
        foreach ([self::windows() ? 'pdo_sqlite' : 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'ctype', 'dom', 'tokenizer', 'gd', 'zip', 'xmlreader', 'simplexml'] as $x) {
            $s[] = ['nama' => "Ekstensi $x", 'lolos' => extension_loaded($x), 'saran' => 'Nyalakan di pengaturan PHP panel hosting.'];
        }
        foreach (['.env' => config('rapor.env'), 'folder storage' => storage_path('app'), 'folder bootstrap/cache' => base_path('bootstrap/cache')] as $n => $p) {
            $s[] = ['nama' => "Bisa menulis ke $n", 'lolos' => is_writable($p), 'saran' => 'Ubah izin menulis lewat pengelola file hosting.'];
        }

        return $s;
    }

    private function cobaDatabase(array $db): void
    {
        try {
            new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset=utf8mb4", $db['username'], $db['password'], [PDO::ATTR_TIMEOUT => 5]);
        } catch (PDOException $e) {
            [$bagian, $pesan] = match ((int) $e->getCode()) {
                1045 => ['db_pengguna', 'Nama pengguna atau kata sandi database ditolak.'],
                1044, 1049 => ['db_nama', 'Database ini belum ada, atau penggunanya belum diberi akses. Periksa di panel hosting.'],
                default => ['db_host', 'Server database tidak bisa dihubungi. Periksa alamat dan port-nya.'],
            };
            throw ValidationException::withMessages([$bagian => $pesan]);
        }
    }

    /** @param array<string, string> $isi */
    public static function tulisEnv(array $isi): void
    {
        $env = file_get_contents(config('rapor.env'));
        foreach ($isi as $k => $v) {
            $baris = $k.'="'.addcslashes($v, '\\"$').'"';
            $env = preg_match("/^#?\s*$k=.*$/m", $env) ? preg_replace_callback("/^#?\s*$k=.*$/m", fn () => $baris, $env, 1) : "$env\n$baris\n";
        }
        /* pastikan bisa dibaca lagi sebelum menimpa file lama */
        $baca = Dotenv::parse($env);
        foreach ($isi as $k => $v) {
            if (($baca[$k] ?? null) !== $v) {
                throw new RuntimeException("Pengaturan $k tidak bisa disimpan ke .env.");
            }
        }
        file_put_contents(config('rapor.env'), $env, LOCK_EX);
    }
}
