<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ujian extends Model
{
    protected $table = 'ujian';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['dihitung' => 'boolean'];
    }
}
