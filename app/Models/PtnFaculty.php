<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PtnFaculty extends Model
{
    protected $fillable = ['ptn_id', 'name'];

    public function ptn()
    {
        return $this->belongsTo(Ptn::class);
    }

    public function studyPrograms()
    {
        return $this->hasMany(PtnStudyProgram::class, 'faculty_id');
    }
}
