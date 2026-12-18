<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Siapa yang mengajukan dan mengunci, dan isi rapor yang dibekukan saat dikunci. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('status_rapor', function (Blueprint $t) {
            $t->foreignId('diajukan_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->timestamp('diajukan_pada')->nullable();
            $t->foreignId('dikunci_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $t->timestamp('dikunci_pada')->nullable();
        });
        Schema::create('cetakan_rapor', function (Blueprint $t) {
            $t->id();
            $t->foreignId('status_id')->unique()->constrained('status_rapor')->cascadeOnDelete();
            $t->longText('isi')->comment('isi rapor, leger, dan pelengkap yang dibekukan saat dikunci, tanpa foto');
            $t->char('sidik', 64);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cetakan_rapor');
        Schema::table('status_rapor', function (Blueprint $t) {
            $t->dropConstrainedForeignId('diajukan_oleh');
            $t->dropConstrainedForeignId('dikunci_oleh');
            $t->dropColumn(['diajukan_pada', 'dikunci_pada']);
        });
    }
};
