<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanPerubahan extends Model
{
    protected $table = 'catatan_perubahan';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['sebelum' => 'array', 'sesudah' => 'array', 'waktu' => 'datetime'];
    }
}
