<?php

namespace App\Models;

use App\Rapor\KunciRapor;
use App\Rapor\RaporDikunci;
use Illuminate\Database\Eloquent\Model;

/** Isi rapor yang dibekukan saat dikunci. Dibuat sekali saat mengunci dan dihapus saat kunci dibuka. */
class CetakanRapor extends Model
{
    protected $table = 'cetakan_rapor';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::updating(fn () => KunciRapor::ini()->dilewati() ?: throw new RaporDikunci('Isi rapor yang sudah dikunci tidak bisa diubah.'));
    }

    public function isi(): array
    {
        return json_decode($this->getAttributes()['isi'], true);
    }
}
