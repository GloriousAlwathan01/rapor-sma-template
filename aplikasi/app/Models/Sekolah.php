<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Rapor\Aturan;

class Sekolah extends Model
{
    protected $table = 'sekolah';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['aturan' => 'array', 'tampilan' => 'array'];
    }

    public function aturanNilai(): Aturan
    {
        return Aturan::dari($this->aturan ?? []);
    }
}
