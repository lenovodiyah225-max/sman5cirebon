<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AcademicRecord;

$count = AcademicRecord::count();
echo "Total Records: $count\n";

$badRecords = AcademicRecord::whereNull('nama_siswa')
    ->orWhere('nama_siswa', '')
    ->orWhereNull('nisn')
    ->get();

echo "Bad Records: " . $badRecords->count() . "\n";
foreach ($badRecords as $r) {
    echo "ID: {$r->id}, Name: '{$r->nama_siswa}', NISN: '{$r->nisn}'\n";
}

$recent = AcademicRecord::where('created_at', '>=', now()->subMinutes(10))->get();
echo "Recent Records (last 10m): " . $recent->count() . "\n";
foreach ($recent as $r) {
    echo "ID: {$r->id}, Name: {$r->nama_siswa}, NISN: {$r->nisn}, Kelas: {$r->kelas}\n";
}
