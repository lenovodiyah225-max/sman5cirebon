<?php

namespace App\Policies;

use App\Models\FinalAverage;
use App\Models\User;

class FinalAveragePolicy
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
        return true; // Publik untuk semua user terautentikasi
    }

    public function view(User $user, FinalAverage $finalAverage): bool
    {
        return true; // Publik untuk semua user terautentikasi
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, FinalAverage $finalAverage): bool
    {
        return false;
    }

    public function delete(User $user, FinalAverage $finalAverage): bool
    {
        return false;
    }
}
