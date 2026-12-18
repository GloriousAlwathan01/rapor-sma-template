<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\CadanganController;
use App\Http\Controllers\CetakController;
use App\Http\Controllers\ImporController;
use App\Http\Controllers\IsianController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KenaikanController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\MuridController;
use App\Http\Controllers\PasangController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SekolahController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\SusunController;
use App\Http\Controllers\TampilanController;
use App\Http\Controllers\TpController;
use App\Http\Middleware\AkunSiap;
use App\Models\CatatanPerubahan;
use Illuminate\Support\Facades\Route;

Route::get('/pasang', [PasangController::class, 'form']);
Route::post('/pasang', [PasangController::class, 'simpan'])->middleware('throttle:10,1');

Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'masuk')->name('login');
    Route::post('/masuk', [MasukController::class, 'masuk']);
    Route::get('/pulihkan', fn () => MasukController::kodePulih() === '' ? abort(404) : view('pulihkan'));
    Route::post('/pulihkan', [MasukController::class, 'pulihkan'])->middleware('throttle:10,5');
});

/* Semua halaman lain wajib masuk. Halaman baru harus ditaruh di dalam kelompok ini. */
Route::middleware(['auth', AkunSiap::class])->group(function () {
    Route::post('/keluar', [MasukController::class, 'keluar']);
    Route::view('/ganti-sandi', 'ganti-sandi');
    Route::post('/ganti-sandi', [MasukController::class, 'gantiSandi'])->middleware('throttle:10,5');
    Route::view('/profil', 'profil');
    Route::post('/profil', [ProfilController::class, 'simpan']);
    Route::get('/foto/{pengguna}', [ProfilController::class, 'foto']);

    Route::get('/', [KelasController::class, 'beranda']);
    Route::scopeBindings()->group(function () {
        Route::get('/kelas/{kelas}', [KelasController::class, 'kelas']);
        Route::get('/kelas/{kelas}/mapel/{mapel:id}', [KelasController::class, 'mapel']);
        Route::get('/kelas/{kelas}/mapel/{mapel:id}/tp', [TpController::class, 'form']);
        Route::post('/kelas/{kelas}/mapel/{mapel:id}/tp', [TpController::class, 'simpan']);
        Route::post('/kelas/{kelas}/simpan', [IsianController::class, 'simpan']);
        Route::get('/kelas/{kelas}/kehadiran', [IsianController::class, 'kehadiran']);
        Route::post('/kelas/{kelas}/tema', [IsianController::class, 'tema']);
        Route::post('/kelas/{kelas}/mapel/{mapel:id}/kirim', [IsianController::class, 'kirim']);
        Route::post('/kelas/{kelas}/mapel/{mapel:id}/tarik', [IsianController::class, 'tarik']);
        Route::get('/kelas/{kelas}/mapel/{mapel:id}/excel', [IsianController::class, 'formatExcel']);
        Route::post('/kelas/{kelas}/mapel/{mapel:id}/excel', [IsianController::class, 'imporExcel']);
        Route::get('/kelas/{kelas}/pilihan', [TpController::class, 'pilihan']);
        Route::post('/kelas/{kelas}/pilihan', [TpController::class, 'simpanPilihan']);
        Route::get('/kelas/{kelas}/murid/{anggota:id}', [KelasController::class, 'murid']);
        Route::get('/kelas/{kelas}/cetak', [CetakController::class, 'halaman']);
        Route::get('/kelas/{kelas}/cetak/data', [CetakController::class, 'data']);
        Route::get('/kelas/{kelas}/leger', [CetakController::class, 'leger']);
        Route::post('/kelas/{kelas}/ajukan', [StatusController::class, 'ajukan']);
        Route::post('/kelas/{kelas}/batal-ajukan', [StatusController::class, 'batal']);
        Route::post('/kelas/{kelas}/kunci', [StatusController::class, 'kunci']);
        Route::post('/kelas/{kelas}/kembalikan', [StatusController::class, 'kembalikan']);
        Route::post('/kelas/{kelas}/buka-kunci', [StatusController::class, 'bukaKunci']);
    });

    Route::middleware('can:admin')->group(function () {
        Route::get('/akun', [AkunController::class, 'daftar']);
        Route::get('/akun/baru', [AkunController::class, 'form']);
        Route::post('/akun', [AkunController::class, 'buat']);
        Route::get('/akun/{pengguna}', [AkunController::class, 'form']);
        Route::post('/akun/{pengguna}', [AkunController::class, 'ubah']);
        Route::post('/akun/{pengguna}/sandi', [AkunController::class, 'aturUlangSandi']);
        Route::post('/akun/{pengguna}/aktif', [AkunController::class, 'aktif']);
        Route::get('/sekolah', [SekolahController::class, 'form']);
        Route::post('/sekolah', [SekolahController::class, 'identitas']);
        Route::post('/sekolah/kepala', [SekolahController::class, 'kepala']);
        Route::post('/sekolah/aturan', [SekolahController::class, 'aturan']);
        Route::post('/sekolah/ujian', [SekolahController::class, 'ujian']);
        Route::get('/cadangan', [CadanganController::class, 'daftar']);
        Route::post('/cadangan', [CadanganController::class, 'buat']);
        Route::post('/cadangan/pulihkan', [CadanganController::class, 'pulihkan']);
        Route::get('/cadangan/{nama}', [CadanganController::class, 'unduh'])->where('nama', '[^/]+');
        Route::get('/tampilan', [TampilanController::class, 'form']);
        Route::post('/tampilan', [TampilanController::class, 'simpan']);

        Route::get('/susun', [SusunController::class, 'daftar']);
        Route::get('/susun/baru', [SusunController::class, 'form']);
        Route::post('/susun', [SusunController::class, 'simpan']);
        Route::get('/kelas/{kelas}/ubah', [SusunController::class, 'form']);
        Route::post('/kelas/{kelas}/ubah', [SusunController::class, 'simpan']);
        Route::post('/kelas/{kelas}/hapus', [SusunController::class, 'hapus']);
        Route::get('/kelas/{kelas}/susun', [SusunController::class, 'mapel']);
        Route::post('/kelas/{kelas}/susun', [SusunController::class, 'simpanMapel']);
        Route::post('/kelas/{kelas}/tambah-mapel', [SusunController::class, 'tambahMapel']);
        Route::post('/kelas/{kelas}/salin-pengajar', [SusunController::class, 'salinPengajar']);
        Route::post('/kelas/{kelas}/hapus-mapel/{mapel:id}', [SusunController::class, 'hapusMapel'])->scopeBindings();

        Route::get('/murid', [MuridController::class, 'daftar']);
        Route::get('/murid/baru', [MuridController::class, 'form']);
        Route::post('/murid', [MuridController::class, 'simpan']);
        Route::get('/murid/{murid}', [MuridController::class, 'form']);
        Route::post('/murid/{murid}', [MuridController::class, 'simpan']);
        Route::post('/murid/{murid}/hapus', [MuridController::class, 'hapus']);
        Route::post('/murid/{murid}/pindah/{anggota:id}', [MuridController::class, 'pindah'])->scopeBindings();
        Route::post('/kelas/{kelas}/foto', [MuridController::class, 'fotoMassal']);

        Route::get('/format/{jenis}/{kelas?}', [ImporController::class, 'format'])->whereIn('jenis', ['murid', 'guru']);
        Route::get('/impor/murid', [ImporController::class, 'form']);
        Route::post('/impor/murid', [ImporController::class, 'unggahMurid']);
        Route::get('/impor/murid/tinjau', [ImporController::class, 'tinjauMurid']);
        Route::post('/impor/murid/simpan', [ImporController::class, 'simpanMurid']);
        Route::post('/impor/guru', [ImporController::class, 'unggahGuru']);
        Route::get('/impor/guru/tinjau', [ImporController::class, 'tinjauGuru']);
        Route::post('/impor/guru/simpan', [ImporController::class, 'simpanGuru']);
        Route::view('/impor/lama', 'murid.impor-lama');
        Route::post('/impor/lama', [ImporController::class, 'unggahLama']);
        Route::get('/impor/lama/tinjau', [ImporController::class, 'tinjauLama']);
        Route::post('/impor/lama/simpan', [ImporController::class, 'simpanLama']);
        Route::post('/impor/batal', [ImporController::class, 'batal']);

        Route::get('/kenaikan', [KenaikanController::class, 'daftar']);
        Route::get('/kenaikan/{kelas}', [KenaikanController::class, 'form']);
        Route::post('/kenaikan/{kelas}', [KenaikanController::class, 'simpan']);

        Route::get('/catatan', fn () => view('catatan', ['catatan' => CatatanPerubahan::orderByDesc('id')->paginate(50)]));
    });
});
