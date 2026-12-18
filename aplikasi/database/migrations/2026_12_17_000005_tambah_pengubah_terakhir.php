<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dipakai untuk memberi tahu siapa yang lebih dulu mengubah isian yang sama. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['nilai', 'rapor'] as $x) {
            Schema::table($x, fn (Blueprint $t) => $t->foreignId('diubah_oleh')->nullable()->constrained('pengguna')->nullOnDelete());
        }
    }

    public function down(): void
    {
        foreach (['nilai', 'rapor'] as $x) {
            Schema::table($x, fn (Blueprint $t) => $t->dropConstrainedForeignId('diubah_oleh'));
        }
    }
};
