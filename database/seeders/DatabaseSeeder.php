<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            PtnSeeder::class,
        ]);

        // Seed initial data for the first guru found
        $guru = \App\Models\User::where('role', 'Guru_BK')->first();
        if ($guru) {
            (new InitialGuruDataSeeder())->run($guru->id);
        }

        // Fix NXDOMAIN issues in PTN websites dynamically
        $this->command->info('Running automatic PTN URL fixes...');
        Artisan::call('ptn:fix-urls');
        $this->command->info(Artisan::output());
    }
}
