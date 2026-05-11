<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PtnAcceptance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nama_siswa',
        'nisn',
        'kelas',
        'universitas',
        'prodi',
        'bukti_lulus',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
