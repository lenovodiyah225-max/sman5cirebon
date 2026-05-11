<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicRecord extends Model
{
    // Mengizinkan semua kolom (termasuk nisn & kelas) untuk disimpan
    protected $guarded = []; 
}
