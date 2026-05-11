<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ptn extends Model
{
    protected $fillable = [
        'name', 'slug', 'type', 'province', 'city', 'description', 
        'image_url', 'logo_url', 'website', 'address'
    ];

    public function faculties()
    {
        return $this->hasMany(PtnFaculty::class);
    }

    public function ukms()
    {
        return $this->hasMany(PtnUkm::class);
    }

    public function activities()
    {
        return $this->hasMany(PtnActivity::class);
    }
}
