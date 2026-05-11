<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Pastikan role sesuai dengan Enum di Migration (Guru_BK & Siswa)
        
        User::updateOrCreate(
            ['email' => 'gurubk@sekolah.com'],
            [
                'name'     => 'Ibu Guru BK',
                'password' => Hash::make('password123'),
                'role'     => 'Guru_BK',
            ]
        );

        User::updateOrCreate(
            ['email' => 'siswa@sekolah.com'],
            [
                'name'     => 'Diyah Siswa',
                'password' => Hash::make('password123'),
                'role'     => 'Siswa',
                'nisn_nip' => '1234567890',
            ]
        );
    }
}
