<?php

namespace App\Policies;

use App\Models\SnbpSubmission;
use App\Models\User;

class SnbpSubmissionPolicy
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

    public function view(User $user, SnbpSubmission $snbpSubmission): bool
    {
        return strtolower($user->role) === 'siswa' && $user->id === $snbpSubmission->user_id;
    }

    public function create(User $user): bool
    {
        return strtolower($user->role) === 'siswa';
    }

    public function update(User $user, SnbpSubmission $snbpSubmission): bool
    {
        return strtolower($user->role) === 'siswa' && $user->id === $snbpSubmission->user_id;
    }

    public function delete(User $user, SnbpSubmission $snbpSubmission): bool
    {
        return false;
    }
}
