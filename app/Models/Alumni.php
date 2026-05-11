<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alumni extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_lengkap',
        'tahun_lulus',
        'universitas',
        'jurusan',
        'dokumen_path',
        'foto_base64',
        'foto_path'
    ];
}
