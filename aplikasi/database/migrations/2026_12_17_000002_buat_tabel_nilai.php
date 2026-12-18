<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapel', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $t->string('nama');
            $t->string('kelompok', 10)->comment('wajib, pilihan, mulok, atau A, B, C');
            $t->string('kurikulum', 15)->comment('daftar mapel tiap kurikulum disimpan supaya bisa dikembalikan');
            $t->boolean('agama')->default(false)->comment('nama mapel mengikuti agama murid');
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->foreignId('guru_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->index(['kelas_id', 'kurikulum']);
        });
        Schema::create('tujuan_pembelajaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
            $t->unsignedTinyInteger('semester');
            $t->string('agama', 20)->default('')->comment('diisi bila TP khusus satu agama');
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->text('isi');
            $t->index(['mapel_id', 'semester']);
        });
        Schema::create('kiriman_nilai', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
            $t->unsignedTinyInteger('semester');
            $t->foreignId('oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->timestamp('dikirim_pada');
            $t->unique(['mapel_id', 'semester']);
        });
        Schema::create('nilai', function (Blueprint $t) {
            $t->id();
            $t->foreignId('anggota_id')->constrained('anggota_kelas')->cascadeOnDelete();
            $t->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
            $t->unsignedTinyInteger('semester');
            foreach (['akhir', 'keterampilan', 'ph1', 'ph2', 'ph3', 'pts', 'pas', 'praktik', 'produk', 'proyek'] as $k) {
                $t->decimal($k, 4, 1)->nullable();
            }
            $t->text('deskripsi')->nullable()->comment('kosong berarti otomatis');
            $t->text('deskripsi_keterampilan')->nullable();
            $t->json('tanda_tp')->nullable()->comment('TP yang ditandai guru: kuat dan perlu');
            $t->timestamps();
            $t->unique(['anggota_id', 'mapel_id', 'semester']);
        });
        Schema::create('nilai_tp', function (Blueprint $t) {
            $t->id();
            $t->foreignId('nilai_id')->constrained('nilai')->cascadeOnDelete();
            $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran')->cascadeOnDelete();
            $t->decimal('angka', 4, 1);
            $t->unique(['nilai_id', 'tujuan_pembelajaran_id']);
        });
        Schema::create('ujian', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 60)->unique();
            $t->string('pengisi', 5)->default('wali')->comment('wali atau guru');
            $t->string('cakupan', 5)->default('umum')->comment('umum atau mapel');
            $t->boolean('dihitung')->default(false);
            $t->unsignedTinyInteger('bobot')->default(20);
        });
        Schema::create('nilai_ujian', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $t->foreignId('anggota_id')->constrained('anggota_kelas')->cascadeOnDelete();
            $t->unsignedTinyInteger('semester');
            $t->unsignedBigInteger('mapel_id')->default(0)->comment('0 berarti berlaku untuk semua mapel');
            $t->decimal('angka', 4, 1);
            $t->unique(['ujian_id', 'anggota_id', 'semester', 'mapel_id']);
        });
        Schema::create('mapel_pilihan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('anggota_id')->constrained('anggota_kelas')->cascadeOnDelete();
            $t->foreignId('mapel_id')->constrained('mapel')->cascadeOnDelete();
            $t->unsignedTinyInteger('semester');
            $t->unique(['anggota_id', 'mapel_id', 'semester']);
        });
        Schema::create('rapor', function (Blueprint $t) {
            $t->id();
            $t->foreignId('anggota_id')->constrained('anggota_kelas')->cascadeOnDelete();
            $t->unsignedTinyInteger('semester');
            foreach (['sakit', 'izin', 'alpa'] as $k) {
                $t->unsignedSmallInteger($k)->nullable();
            }
            $t->text('catatan')->nullable();
            $t->string('putusan')->default('');
            $t->json('kokurikuler')->nullable();
            $t->json('sikap')->nullable();
            $t->json('ekstrakurikuler')->nullable();
            $t->json('prestasi')->nullable();
            $t->timestamps();
            $t->unique(['anggota_id', 'semester']);
        });
        Schema::create('catatan_perubahan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->string('nama_pengguna')->default('');
            $t->string('tindakan', 500);
            $t->string('objek', 40)->default('');
            $t->unsignedBigInteger('objek_id')->nullable();
            $t->json('sebelum')->nullable();
            $t->json('sesudah')->nullable();
            $t->timestamp('waktu')->index();
            $t->index(['objek', 'objek_id']);
        });
    }

    public function down(): void
    {
        foreach (['catatan_perubahan', 'rapor', 'mapel_pilihan', 'nilai_ujian', 'ujian', 'nilai_tp', 'nilai', 'kiriman_nilai', 'tujuan_pembelajaran', 'mapel'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
