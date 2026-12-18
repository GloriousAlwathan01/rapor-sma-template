<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sekolah', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            foreach (['npsn', 'alamat', 'desa', 'kecamatan', 'kota', 'provinsi', 'kode_pos', 'telepon', 'situs', 'email', 'kementerian'] as $k) {
                $t->string($k)->default('');
            }
            $t->mediumText('logo')->nullable();
            $t->string('kurikulum', 10)->default('merdeka');
            $t->json('aturan');
            $t->json('tampilan')->nullable();
            $t->timestamps();
        });
        Schema::create('pengguna', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('nama_pengguna')->unique();
            $t->string('nip', 30)->nullable();
            $t->string('kata_sandi');
            $t->boolean('admin')->default(false);
            $t->boolean('aktif')->default(true);
            $t->boolean('wajib_ganti_sandi')->default(true);
            $t->mediumText('foto')->nullable();
            $t->rememberToken();
            $t->timestamp('terakhir_masuk')->nullable();
            $t->timestamps();
        });
        Schema::create('kepala_sekolah', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('nip', 30)->default('');
            $t->date('mulai')->nullable()->unique()->comment('kosong berarti sejak awal');
        });
        Schema::create('kelas', function (Blueprint $t) {
            $t->id();
            $t->string('tahun_ajaran', 9)->index();
            $t->string('nama', 60);
            $t->unsignedTinyInteger('tingkat');
            $t->string('kurikulum', 10)->default('merdeka');
            $t->string('jurusan', 10)->default('');
            $t->foreignId('wali_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->timestamps();
            $t->unique(['tahun_ajaran', 'nama']);
        });
        Schema::create('status_rapor', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $t->unsignedTinyInteger('semester');
            $t->string('status', 10)->default('draf')->comment('draf, diajukan, dikunci');
            $t->string('alasan_kembali', 500)->default('');
            $t->date('tanggal_rapor')->nullable();
            $t->string('tema_kokurikuler')->default('');
            $t->timestamps();
            $t->unique(['kelas_id', 'semester']);
        });
        Schema::create('murid', function (Blueprint $t) {
            $t->id();
            $t->string('nama')->index();
            $t->string('nis', 30)->default('');
            $t->string('nisn', 20)->nullable()->unique();
            $t->string('jenis_kelamin', 1)->default('');
            $t->string('tempat_lahir')->default('');
            $t->date('tanggal_lahir')->nullable();
            $t->string('agama', 20)->default('');
            foreach (['status_keluarga', 'anak_ke', 'alamat', 'telepon', 'sekolah_asal', 'diterima_kelas', 'ayah', 'ibu', 'pekerjaan_ayah', 'pekerjaan_ibu', 'alamat_ortu', 'telepon_ortu', 'wali', 'alamat_wali', 'telepon_wali', 'pekerjaan_wali'] as $k) {
                $t->string($k, 300)->default('');
            }
            $t->date('diterima_tanggal')->nullable();
            $t->mediumText('foto')->nullable();
            $t->timestamps();
        });
        Schema::create('anggota_kelas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $t->foreignId('murid_id')->constrained('murid')->cascadeOnDelete();
            $t->unique(['kelas_id', 'murid_id']);
        });
    }

    public function down(): void
    {
        foreach (['anggota_kelas', 'murid', 'status_rapor', 'kelas', 'kepala_sekolah', 'pengguna', 'sekolah'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
