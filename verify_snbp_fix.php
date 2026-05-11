<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\SnbpSubmission;
use Illuminate\Support\Facades\Auth;

$user = User::where('role', 'Siswa')->first();
if ($user) {
    echo "Simulating submission for {$user->name}...\n";
    Auth::login($user);
    
    $data = [
        'ptn_1' => 'Universitas Indonesia',
        'prodi_1' => 'Sistem Informasi',
        'ptn_2' => 'Institut Teknologi Bandung',
        'prodi_2' => 'Informatika',
        'status' => 'Submitted'
    ];
    
    $submission = SnbpSubmission::updateOrCreate(['user_id' => $user->id], $data);
    
    echo "Submission updated. ID: {$submission->id}\n";
    echo "Pilihan 1: {$submission->ptn_1} - {$submission->prodi_1}\n";
    echo "Pilihan 2: {$submission->ptn_2} - {$submission->prodi_2}\n";
    
    if ($submission->ptn_2 === 'Institut Teknologi Bandung') {
        echo "SUCCESS: Choice 2 saved correctly.\n";
    } else {
        echo "FAILURE: Choice 2 still not saving.\n";
    }
} else {
    echo "No Siswa found for testing.\n";
}
