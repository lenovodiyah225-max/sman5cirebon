<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class FinalAverage extends Model {
    protected $fillable = ['user_id', 'rata_rata_mapel', 'rata_rata_keseluruhan'];
    protected $casts = ['rata_rata_mapel' => 'array'];
}
