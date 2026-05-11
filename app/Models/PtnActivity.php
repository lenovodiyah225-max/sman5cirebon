<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PtnActivity extends Model
{
    protected $fillable = ['ptn_id', 'name', 'description'];

    public function ptn()
    {
        return $this->belongsTo(Ptn::class);
    }
}
