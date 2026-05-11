<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SnbpSubmission extends Model {
    protected $fillable = ['user_id', 'ptn_1', 'prodi_1', 'ptn_2', 'prodi_2', 'status'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
