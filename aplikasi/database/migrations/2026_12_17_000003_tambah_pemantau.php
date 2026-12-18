<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', fn (Blueprint $t) => $t->boolean('pemantau')->default(false)->after('admin')->comment('kepala sekolah: melihat semua kelas tanpa mengubah'));
    }

    public function down(): void
    {
        Schema::table('pengguna', fn (Blueprint $t) => $t->dropColumn('pemantau'));
    }
};
