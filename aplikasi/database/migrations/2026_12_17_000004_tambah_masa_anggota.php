<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Murid yang pindah atau keluar di tengah tahun tetap tercatat di kelas lamanya untuk semester yang sudah lewat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggota_kelas', function (Blueprint $t) {
            $t->unsignedTinyInteger('dari_semester')->default(1);
            $t->unsignedTinyInteger('sampai_semester')->default(2)->comment('0 berarti keluar sebelum semester 1 selesai');
        });
    }

    public function down(): void
    {
        Schema::table('anggota_kelas', fn (Blueprint $t) => $t->dropColumn(['dari_semester', 'sampai_semester']));
    }
};
