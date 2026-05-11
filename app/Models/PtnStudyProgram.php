<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PtnStudyProgram extends Model
{
    protected $fillable = ['faculty_id', 'name', 'level', 'accreditation'];

    public function faculty()
    {
        return $this->belongsTo(PtnFaculty::class, 'faculty_id');
    }
}
