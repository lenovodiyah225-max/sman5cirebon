<?php

namespace App\Policies;

use App\Models\AcademicRecord;
use App\Models\User;

class AcademicRecordPolicy
{
    public function before(User $user, string $ability): bool|null
    {
        if (strtolower($user->role) === 'guru_bk') {
            return true;
        }
        
        return null;
    }

    public function viewAny(User $user): bool
    {
        return strtolower($user->role) === 'siswa';
    }

    public function view(User $user, AcademicRecord $academicRecord): bool
    {
        return strtolower($user->role) === 'siswa' && $user->id === $academicRecord->user_id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AcademicRecord $academicRecord): bool
    {
        return strtolower($user->role) === 'siswa' && $user->id === $academicRecord->user_id;
    }

    public function delete(User $user, AcademicRecord $academicRecord): bool
    {
        return false;
    }
}
